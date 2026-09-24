<?php

declare(strict_types=1);

namespace Siberfx\MailSdkKerioConnect\Mailboxes;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Siberfx\MailSdkKerioConnect\Contracts\MailboxProvisioner;
use Siberfx\MailSdkKerioConnect\Contracts\RpcClient;
use Siberfx\MailSdkKerioConnect\Exceptions\KerioConnectException;

/**
 * Mailbox provisioning on Kerio Connect: create, look up and enable/disable mailboxes per
 * domain, plus alias management (`emailAddresses`).
 *
 * Scope is deliberately the user level inside an already existing domain — creating the
 * domain itself (DNS records, the Kerio domain object) is an infrastructure step, not
 * something an application does at tenant signup.
 */
final class MailboxManager implements MailboxProvisioner
{
    private const DOMAIN_CACHE_TTL = 300;

    public function __construct(
        private readonly RpcClient $client,
        private readonly CacheRepository $cache,
    ) {}

    /**
     * @return array<int, array{id: string, loginName: string, fullName: string, isEnabled: bool, emailAddresses: string[]}>
     */
    public function list(string $domain): array
    {
        $result = $this->client->call('Users.get', [
            'domainId' => $this->domainId($domain),
            'query' => ['fields' => ['id', 'loginName', 'fullName', 'isEnabled', 'emailAddresses']],
        ]);

        return $result['list'] ?? [];
    }

    public function exists(string $domain, string $login): bool
    {
        return $this->find($domain, $login) !== null;
    }

    /**
     * @return array{id: string, loginName: string, fullName: string, isEnabled: bool, emailAddresses: string[]}|null
     */
    public function find(string $domain, string $login): ?array
    {
        foreach ($this->list($domain) as $user) {
            if (strcasecmp($user['loginName'], $login) === 0) {
                return $user;
            }
        }

        return null;
    }

    /**
     * Creates a new mailbox. Throws if the login already exists on this domain — this is
     * deliberately not an upsert, so provisioning code has to check `exists()` first and
     * can never silently reset an existing mailbox's password.
     */
    public function create(
        string $domain,
        string $login,
        string $password,
        string $fullName,
        bool $isEnabled = true,
    ): void {
        if ($this->exists($domain, $login)) {
            throw new KerioConnectException("KerioConnect: mailbox {$login}@{$domain} already exists.");
        }

        $this->client->call('Users.create', [
            'users' => [[
                'loginName' => $login,
                'domainId' => $this->domainId($domain),
                'fullName' => $fullName,
                'password' => $password,
                'isEnabled' => $isEnabled,
                'dataSource' => 'Internal',
            ]],
        ]);
    }

    public function setEnabled(string $domain, string $login, bool $enabled): void
    {
        $this->client->call('Users.set', [
            'userIds' => [$this->userId($domain, $login)],
            'pattern' => ['isEnabled' => $enabled],
        ]);
    }

    public function setPassword(string $domain, string $login, string $password): void
    {
        $this->client->call('Users.set', [
            'userIds' => [$this->userId($domain, $login)],
            'pattern' => ['password' => $password],
        ]);
    }

    /**
     * Adds an extra email address (an alias on the same domain) to an existing mailbox —
     * this is how e.g. `noreply@` becomes a valid From address on the `operations@` mailbox.
     *
     * Two Kerio quirks: `emailAddresses` in `Users.set` is a plain array of local parts (not
     * an array of objects), and the field is replaced wholesale, so the current list is read
     * back first and the alias appended to it.
     */
    public function addEmailAddress(string $domain, string $login, string $alias): void
    {
        $user = $this->find($domain, $login);
        if ($user === null) {
            throw new KerioConnectException("KerioConnect: mailbox {$login}@{$domain} not found.");
        }

        $addresses = $user['emailAddresses'] ?? [];
        if (in_array($alias, $addresses, true)) {
            return;
        }
        $addresses[] = $alias;

        $this->client->call('Users.set', [
            'userIds' => [$user['id']],
            'pattern' => ['emailAddresses' => $addresses],
        ]);
    }

    private function userId(string $domain, string $login): string
    {
        $user = $this->find($domain, $login);
        if ($user === null) {
            throw new KerioConnectException("KerioConnect: mailbox {$login}@{$domain} not found.");
        }

        return $user['id'];
    }

    /**
     * Resolves a domain name to its Kerio domain id. Cached briefly, because every user
     * call needs it and domains barely ever change.
     */
    private function domainId(string $domain): string
    {
        $cacheKey = 'kerioconnect:domain:'.strtolower($domain);

        $cached = $this->cache->get($cacheKey);
        if (is_string($cached)) {
            return $cached;
        }

        $result = $this->client->call('Domains.get', [
            'query' => ['fields' => ['id', 'name']],
        ]);

        foreach ($result['list'] ?? [] as $row) {
            if (strcasecmp($row['name'], $domain) === 0) {
                $this->cache->put($cacheKey, $row['id'], self::DOMAIN_CACHE_TTL);

                return $row['id'];
            }
        }

        throw new KerioConnectException("KerioConnect: domain {$domain} not found on the mail server.");
    }
}
