<?php

declare(strict_types=1);

namespace Siberfx\MailSdkKerioConnect\Support;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Siberfx\MailSdkKerioConnect\Contracts\RpcClient;
use Siberfx\MailSdkKerioConnect\Exceptions\KerioConnectAuthException;
use Siberfx\MailSdkKerioConnect\Exceptions\KerioConnectException;

/**
 * Thin JSON-RPC layer for the Kerio Connect admin API (`<base-url>/admin/api/jsonrpc/`).
 *
 * A Kerio session consists of an X-Token header AND a cookie — the two belong together,
 * so they are stored and sent as a pair. Sessions are reused from the cache for
 * `config('kerioconnect.token_ttl')` seconds instead of logging in per call, and on a
 * session error the client logs in again exactly once and replays the call — never more,
 * which keeps a broken credential from turning into a login loop against the mail server.
 */
class JsonRpcClient implements RpcClient
{
    private const CACHE_KEY = 'kerioconnect:session';

    private int $requestId = 0;

    public function __construct(
        private readonly ClientInterface $http,
        private readonly CacheRepository $cache,
        private readonly string $baseUrl,
        private readonly string $adminUsername,
        private readonly string $adminPassword,
        private readonly int $tokenTtl,
    ) {}

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed> the "result" object of the RPC response
     *
     * @throws KerioConnectException
     */
    public function call(string $method, array $params = []): array
    {
        $session = $this->session();

        try {
            return $this->request($method, $params, $session);
        } catch (KerioConnectAuthException) {
            // Session expired or invalid — try one fresh login, then fail for good.
            $this->cache->forget(self::CACHE_KEY);
            $session = $this->session(forceLogin: true);

            return $this->request($method, $params, $session);
        }
    }

    /**
     * @param  array<string, mixed>  $params
     * @param  array{token: string, cookie: string}  $session
     * @return array<string, mixed>
     */
    private function request(string $method, array $params, array $session): array
    {
        $payload = [
            'jsonrpc' => '2.0',
            'id' => ++$this->requestId,
            'method' => $method,
        ];

        if ($params !== []) {
            $payload['params'] = $params;
        }

        try {
            $response = $this->http->request('POST', $this->endpoint(), [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'X-Token' => $session['token'],
                    'Cookie' => $session['cookie'],
                ],
                'json' => $payload,
            ]);
        } catch (GuzzleException $e) {
            throw new KerioConnectException("KerioConnect {$method}: HTTP error — {$e->getMessage()}", previous: $e);
        }

        $body = json_decode((string) $response->getBody(), true);

        if (! is_array($body)) {
            throw new KerioConnectException("KerioConnect {$method}: unexpected response (not valid JSON).");
        }

        if (isset($body['error'])) {
            $code = (int) ($body['error']['code'] ?? 0);
            $message = (string) ($body['error']['message'] ?? 'unknown error');

            if ($this->looksLikeSessionError($code, $message)) {
                throw new KerioConnectAuthException("invalid session: {$message}");
            }

            throw KerioConnectException::fromRpcError($method, $code, $message);
        }

        $result = $body['result'] ?? [];

        // Batch calls (Users.create and friends) report per-item failures in result.errors —
        // no HTTP or RPC error, but the item did not succeed, so surface it as one.
        if (is_array($result) && ! empty($result['errors'] ?? [])) {
            throw KerioConnectException::fromRpcError($method, 0, 'one or more items failed', $result['errors']);
        }

        return $result;
    }

    private function looksLikeSessionError(int $code, string $message): bool
    {
        if (in_array($code, [-32001, -32002, 403], true)) {
            return true;
        }

        return (bool) preg_match('/session|not\s*logged|invalid\s*token|token\s*expired/i', $message);
    }

    /**
     * @return array{token: string, cookie: string}
     */
    private function session(bool $forceLogin = false): array
    {
        if (! $forceLogin) {
            $cached = $this->cache->get(self::CACHE_KEY);
            if (is_array($cached) && isset($cached['token'], $cached['cookie'])) {
                return $cached;
            }
        }

        $session = $this->login();
        $this->cache->put(self::CACHE_KEY, $session, $this->tokenTtl);

        return $session;
    }

    /**
     * @return array{token: string, cookie: string}
     */
    private function login(): array
    {
        try {
            $response = $this->http->request('POST', $this->endpoint(), [
                'headers' => ['Content-Type' => 'application/json'],
                'json' => [
                    'jsonrpc' => '2.0',
                    'id' => ++$this->requestId,
                    'method' => 'Session.login',
                    'params' => [
                        'userName' => $this->adminUsername,
                        'password' => $this->adminPassword,
                        'application' => [
                            'name' => 'mail-sdk-kerioconnect',
                            'vendor' => 'Siberfx',
                            'version' => '1.0',
                        ],
                    ],
                ],
            ]);
        } catch (GuzzleException $e) {
            throw new KerioConnectAuthException("KerioConnect Session.login: HTTP error — {$e->getMessage()}", previous: $e);
        }

        $body = json_decode((string) $response->getBody(), true);
        $token = $body['result']['token'] ?? null;

        if (! is_string($token) || $token === '') {
            $message = $body['error']['message'] ?? 'no token in response';
            throw new KerioConnectAuthException("KerioConnect Session.login failed: {$message}");
        }

        $cookie = $this->extractCookie($response->getHeader('Set-Cookie'));

        return ['token' => $token, 'cookie' => $cookie];
    }

    /**
     * @param  string[]  $setCookieHeaders
     */
    private function extractCookie(array $setCookieHeaders): string
    {
        $pairs = [];
        foreach ($setCookieHeaders as $header) {
            $pairs[] = explode(';', $header, 2)[0];
        }

        return implode('; ', $pairs);
    }

    private function endpoint(): string
    {
        return rtrim($this->baseUrl, '/').'/admin/api/jsonrpc/';
    }
}
