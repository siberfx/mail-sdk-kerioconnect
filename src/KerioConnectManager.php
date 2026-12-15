<?php

declare(strict_types=1);

namespace Siberfx\MailSdkKerioConnect;

use Illuminate\Contracts\Container\Container;
use Siberfx\MailSdkKerioConnect\Contracts\MailboxProvisioner;
use Siberfx\MailSdkKerioConnect\Contracts\MailTransport;
use Siberfx\MailSdkKerioConnect\Contracts\RpcClient;

/**
 * Entry point of the SDK (`KerioConnect::mailboxes()` / `::mail()` / `::client()`).
 *
 * Sub-components are pulled from the container on first use rather than injected up
 * front, so an application that only sends mail never builds an admin API client (and
 * never opens a session against the mail server), and vice versa.
 *
 * Prefer type-hinting the contracts directly in your own classes — this manager exists
 * for the facade and for call sites that need more than one component.
 */
final class KerioConnectManager
{
    public function __construct(private readonly Container $container) {}

    public function mailboxes(): MailboxProvisioner
    {
        return $this->container->make(MailboxProvisioner::class);
    }

    public function mail(): MailTransport
    {
        return $this->container->make(MailTransport::class);
    }

    /**
     * Direct access to the JSON-RPC layer, for API methods that have no dedicated wrapper yet.
     */
    public function client(): RpcClient
    {
        return $this->container->make(RpcClient::class);
    }

    /**
     * IMAP connection settings for one mailbox, from `config('kerioconnect.imap')`, in the
     * shape IMAP clients expect. The SDK does not open the connection itself.
     *
     * @return array{host: string, port: int, encryption: string, username: string, password: string}
     */
    public function imapConnection(string $username, string $password): array
    {
        $imap = (array) $this->container->make('config')->get('kerioconnect.imap', []);

        return [
            'host' => (string) ($imap['host'] ?? ''),
            'port' => (int) ($imap['port'] ?? 993),
            'encryption' => (string) ($imap['encryption'] ?? 'ssl'),
            'username' => $username,
            'password' => $password,
        ];
    }
}
