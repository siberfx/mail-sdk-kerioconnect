<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;
use Siberfx\MailSdkKerioConnect\Contracts\MailboxProvisioner;
use Siberfx\MailSdkKerioConnect\Contracts\MailTransport;
use Siberfx\MailSdkKerioConnect\Contracts\RpcClient;
use Siberfx\MailSdkKerioConnect\Facades\KerioConnect;
use Siberfx\MailSdkKerioConnect\KerioConnectManager;
use Siberfx\MailSdkKerioConnect\Mail\MailSender;
use Siberfx\MailSdkKerioConnect\Mailboxes\MailboxManager;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

/**
 * Stands in for an application service: it only knows the contracts, the container does the rest.
 */
final class ProvisioningConsumer
{
    public function __construct(
        public readonly MailboxProvisioner $mailboxes,
        public readonly MailTransport $mail,
    ) {}
}

it('merges the package config without publishing', function () {
    expect(config('kerioconnect.token_ttl'))->toBe(600)
        ->and(config('kerioconnect.smtp.port'))->toBe(587)
        ->and(config('kerioconnect.imap.port'))->toBe(993)
        ->and(config('kerioconnect.imap.encryption'))->toBe('ssl');
});

it('resolves every contract to its implementation', function () {
    expect(app(MailboxProvisioner::class))->toBeInstanceOf(MailboxManager::class)
        ->and(app(MailTransport::class))->toBeInstanceOf(MailSender::class)
        ->and(app(RpcClient::class))->toBeInstanceOf(RpcClient::class);
});

it('binds contracts as singletons so the session cache is shared', function () {
    expect(app(RpcClient::class))->toBe(app(RpcClient::class))
        ->and(app(MailboxProvisioner::class))->toBe(app(MailboxManager::class));
});

it('auto-injects contracts into application classes', function () {
    $consumer = app(ProvisioningConsumer::class);

    expect($consumer->mailboxes)->toBeInstanceOf(MailboxManager::class)
        ->and($consumer->mail)->toBeInstanceOf(MailSender::class);
});

it('exposes each component through the facade', function () {
    expect(app('kerioconnect'))->toBeInstanceOf(KerioConnectManager::class)
        ->and(KerioConnect::mailboxes())->toBeInstanceOf(MailboxProvisioner::class)
        ->and(KerioConnect::mail())->toBeInstanceOf(MailTransport::class)
        ->and(KerioConnect::client())->toBeInstanceOf(RpcClient::class);
});

it('registers a kerioconnect transport for Laravel mailers', function () {
    config()->set('mail.mailers.kerioconnect', ['transport' => 'kerioconnect']);

    $transport = Mail::mailer('kerioconnect')->getSymfonyTransport();

    expect($transport)->toBeInstanceOf(EsmtpTransport::class)
        ->and($transport->getStream()->getHost())->toBe('mail.example.com')
        ->and($transport->getStream()->getPort())->toBe(587)
        ->and($transport->getUsername())->toBe('noreply@example.com');
});

it('lets a mailer override the kerioconnect smtp defaults', function () {
    config()->set('mail.mailers.kerio-other', ['transport' => 'kerioconnect', 'host' => 'other.example.com', 'port' => 465]);

    $transport = Mail::mailer('kerio-other')->getSymfonyTransport();

    expect($transport->getStream()->getHost())->toBe('other.example.com')
        ->and($transport->getStream()->getPort())->toBe(465)
        ->and($transport->getStream()->isTLS())->toBeTrue();
});

it('returns imap connection settings for a mailbox', function () {
    config()->set('kerioconnect.imap.host', 'imap.example.com');

    expect(KerioConnect::imapConnection('box@example.com', 'pw'))->toBe([
        'host' => 'imap.example.com',
        'port' => 993,
        'encryption' => 'ssl',
        'username' => 'box@example.com',
        'password' => 'pw',
    ]);
});
