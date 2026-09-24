<?php

declare(strict_types=1);

namespace Siberfx\MailSdkKerioConnect\Tests\Unit;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use PHPUnit\Framework\TestCase;
use Siberfx\MailSdkKerioConnect\Exceptions\KerioConnectException;
use Siberfx\MailSdkKerioConnect\Support\JsonRpcClient;

final class JsonRpcClientTest extends TestCase
{
    private function makeClient(MockHandler $mock, ?Repository $cache = null): JsonRpcClient
    {
        $handlerStack = HandlerStack::create($mock);
        $http = new Client(['handler' => $handlerStack]);

        return new JsonRpcClient(
            http: $http,
            cache: $cache ?? new Repository(new ArrayStore),
            baseUrl: 'https://mail.example.com:4040',
            adminUsername: 'administrator',
            adminPassword: 'secret',
            tokenTtl: 600,
        );
    }

    public function test_it_logs_in_once_and_reuses_the_cached_session_for_a_second_call(): void
    {
        $mock = new MockHandler([
            new Response(200, ['Set-Cookie' => 'JSESSIONID=abc123; Path=/'], json_encode([
                'jsonrpc' => '2.0', 'id' => 1, 'result' => ['token' => 'tok-1'],
            ])),
            new Response(200, [], json_encode([
                'jsonrpc' => '2.0', 'id' => 2, 'result' => ['list' => ['first-call']],
            ])),
            new Response(200, [], json_encode([
                'jsonrpc' => '2.0', 'id' => 3, 'result' => ['list' => ['second-call']],
            ])),
        ]);

        $client = $this->makeClient($mock);

        $first = $client->call('Users.get', ['domainId' => 'x']);
        $second = $client->call('Users.get', ['domainId' => 'x']);

        self::assertSame(['first-call'], $first['list']);
        self::assertSame(['second-call'], $second['list']);
        // Three HTTP calls expected: 1 login + 2 data calls — no second login for the second call.
        self::assertCount(0, $mock);
    }

    public function test_a_session_error_triggers_exactly_one_relogin_and_retry(): void
    {
        $mock = new MockHandler([
            // First (soon stale) login
            new Response(200, ['Set-Cookie' => 'JSESSIONID=stale'], json_encode([
                'jsonrpc' => '2.0', 'id' => 1, 'result' => ['token' => 'tok-stale'],
            ])),
            // Call rejected because the session expired
            new Response(200, [], json_encode([
                'jsonrpc' => '2.0', 'id' => 2, 'error' => ['code' => -32001, 'message' => 'Invalid session'],
            ])),
            // Fresh login
            new Response(200, ['Set-Cookie' => 'JSESSIONID=fresh'], json_encode([
                'jsonrpc' => '2.0', 'id' => 3, 'result' => ['token' => 'tok-fresh'],
            ])),
            // Retry succeeds
            new Response(200, [], json_encode([
                'jsonrpc' => '2.0', 'id' => 4, 'result' => ['list' => ['ok']],
            ])),
        ]);

        $client = $this->makeClient($mock);

        $result = $client->call('Users.get', ['domainId' => 'x']);

        self::assertSame(['ok'], $result['list']);
        self::assertCount(0, $mock);
    }

    public function test_a_non_session_rpc_error_throws_without_retrying_login(): void
    {
        $mock = new MockHandler([
            new Response(200, ['Set-Cookie' => 'JSESSIONID=abc'], json_encode([
                'jsonrpc' => '2.0', 'id' => 1, 'result' => ['token' => 'tok-1'],
            ])),
            new Response(200, [], json_encode([
                'jsonrpc' => '2.0', 'id' => 2, 'error' => ['code' => -32602, 'message' => 'Invalid params.'],
            ])),
        ]);

        $client = $this->makeClient($mock);

        $this->expectException(KerioConnectException::class);
        $this->expectExceptionMessage('Invalid params.');

        $client->call('Users.get', ['domainId' => 'x']);
    }

    public function test_batch_call_item_errors_throw_even_without_a_top_level_rpc_error(): void
    {
        $mock = new MockHandler([
            new Response(200, ['Set-Cookie' => 'JSESSIONID=abc'], json_encode([
                'jsonrpc' => '2.0', 'id' => 1, 'result' => ['token' => 'tok-1'],
            ])),
            new Response(200, [], json_encode([
                'jsonrpc' => '2.0', 'id' => 2, 'result' => [
                    'errors' => [['inputIndex' => 0, 'message' => 'User already exists']],
                    'result' => [],
                ],
            ])),
        ]);

        $client = $this->makeClient($mock);

        $this->expectException(KerioConnectException::class);
        $this->expectExceptionMessage('User already exists');

        $client->call('Users.create', ['users' => [['loginName' => 'dup']]]);
    }
}
