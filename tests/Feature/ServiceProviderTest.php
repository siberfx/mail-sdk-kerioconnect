<?php

declare(strict_types=1);

namespace Siberfx\MailSdkKerioConnect\Tests\Feature;

use Orchestra\Testbench\TestCase;
use Siberfx\MailSdkKerioConnect\Contracts\MailboxProvisioner;
use Siberfx\MailSdkKerioConnect\Contracts\MailTransport;
use Siberfx\MailSdkKerioConnect\Contracts\RpcClient;
use Siberfx\MailSdkKerioConnect\Facades\KerioConnect;
use Siberfx\MailSdkKerioConnect\KerioConnectManager;
use Siberfx\MailSdkKerioConnect\KerioConnectServiceProvider;
use Siberfx\MailSdkKerioConnect\Mail\MailSender;
use Siberfx\MailSdkKerioConnect\Mailboxes\MailboxManager;

final class ServiceProviderTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [KerioConnectServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['KerioConnect' => KerioConnect::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('kerioconnect.base_url', 'https://mail.example.com:4040');
        $app['config']->set('kerioconnect.admin.password', 'secret');
        $app['config']->set('kerioconnect.smtp.host', 'mail.example.com');
        $app['config']->set('kerioconnect.smtp.from_address', 'noreply@example.com');
    }

    public function test_the_package_config_is_merged_without_publishing(): void
    {
        self::assertSame(600, config('kerioconnect.token_ttl'));
        self::assertSame(587, config('kerioconnect.smtp.port'));
    }

    public function test_every_contract_resolves_to_its_implementation(): void
    {
        self::assertInstanceOf(MailboxManager::class, $this->app->make(MailboxProvisioner::class));
        self::assertInstanceOf(MailSender::class, $this->app->make(MailTransport::class));
        self::assertInstanceOf(RpcClient::class, $this->app->make(RpcClient::class));
    }

    public function test_contracts_are_singletons_so_the_session_cache_is_shared(): void
    {
        self::assertSame($this->app->make(RpcClient::class), $this->app->make(RpcClient::class));
        self::assertSame($this->app->make(MailboxProvisioner::class), $this->app->make(MailboxManager::class));
    }

    public function test_contracts_are_auto_injected_into_application_classes(): void
    {
        $consumer = $this->app->make(ProvisioningConsumer::class);

        self::assertInstanceOf(MailboxManager::class, $consumer->mailboxes);
        self::assertInstanceOf(MailSender::class, $consumer->mail);
    }

    public function test_the_facade_exposes_each_component(): void
    {
        self::assertInstanceOf(KerioConnectManager::class, $this->app->make('kerioconnect'));
        self::assertInstanceOf(MailboxProvisioner::class, KerioConnect::mailboxes());
        self::assertInstanceOf(MailTransport::class, KerioConnect::mail());
        self::assertInstanceOf(RpcClient::class, KerioConnect::client());
    }
}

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
