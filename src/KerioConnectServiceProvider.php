<?php

declare(strict_types=1);

namespace Siberfx\MailSdkKerioConnect;

use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Mail\MailManager;
use Illuminate\Support\ServiceProvider;
use Siberfx\MailSdkKerioConnect\Contracts\MailboxProvisioner;
use Siberfx\MailSdkKerioConnect\Contracts\MailTransport;
use Siberfx\MailSdkKerioConnect\Contracts\RpcClient;
use Siberfx\MailSdkKerioConnect\Mail\KerioTransportFactory;
use Siberfx\MailSdkKerioConnect\Mail\MailSender;
use Siberfx\MailSdkKerioConnect\Mailboxes\MailboxManager;
use Siberfx\MailSdkKerioConnect\Support\JsonRpcClient;

/**
 * Registered automatically through Laravel's package discovery (`extra.laravel.providers`
 * in composer.json) — installing the package is all that is needed, there is nothing to
 * add to `bootstrap/providers.php` or `config/app.php`.
 *
 * Everything is bound against the contracts in `Siberfx\MailSdkKerioConnect\Contracts`,
 * so any controller, job, command or listener can simply type-hint `MailTransport`,
 * `MailboxProvisioner` or `RpcClient` and have it injected. All bindings are singletons
 * built from closures, so nothing connects to the mail server until it is actually used.
 */
class KerioConnectServiceProvider extends ServiceProvider
{
    /**
     * The HTTP client key used for the admin API, kept private to this package so it
     * never collides with an application-level Guzzle binding.
     */
    private const HTTP_CLIENT = 'kerioconnect.http';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/kerioconnect.php', 'kerioconnect');

        $this->registerHttpClient();
        $this->registerRpcClient();
        $this->registerMailboxProvisioner();
        $this->registerMailTransport();
        $this->registerManager();
    }

    public function boot(): void
    {
        $this->registerLaravelMailTransport();

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/kerioconnect.php' => $this->app->configPath('kerioconnect.php'),
            ], 'kerioconnect-config');
        }

        $this->registerAboutCommand();
    }

    private function registerHttpClient(): void
    {
        $this->app->singleton(self::HTTP_CLIENT, fn (Container $app) => new GuzzleClient([
            'timeout' => (float) $app['config']->get('kerioconnect.timeout', 10),
            'verify' => (bool) $app['config']->get('kerioconnect.verify_tls', true),
        ]));
    }

    private function registerRpcClient(): void
    {
        $this->app->singleton(JsonRpcClient::class, function (Container $app) {
            $config = $app['config']->get('kerioconnect');

            return new JsonRpcClient(
                http: $app->make(self::HTTP_CLIENT),
                cache: $this->cacheStore($app),
                baseUrl: (string) ($config['base_url'] ?? ''),
                adminUsername: (string) ($config['admin']['username'] ?? ''),
                adminPassword: (string) ($config['admin']['password'] ?? ''),
                tokenTtl: (int) ($config['token_ttl'] ?? 600),
            );
        });

        $this->app->alias(JsonRpcClient::class, RpcClient::class);
    }

    private function registerMailboxProvisioner(): void
    {
        $this->app->singleton(MailboxManager::class, fn (Container $app) => new MailboxManager(
            client: $app->make(RpcClient::class),
            cache: $this->cacheStore($app),
        ));

        $this->app->alias(MailboxManager::class, MailboxProvisioner::class);
    }

    private function registerMailTransport(): void
    {
        $this->app->singleton(MailSender::class, function (Container $app) {
            $smtp = $app['config']->get('kerioconnect.smtp', []);

            return new MailSender(
                host: (string) ($smtp['host'] ?? ''),
                port: (int) ($smtp['port'] ?? 587),
                encryption: $smtp['encryption'] ?? null,
                username: $smtp['username'] ?? null,
                password: $smtp['password'] ?? null,
                fromAddress: $smtp['from_address'] ?? null,
                fromName: $smtp['from_name'] ?? null,
            );
        });

        $this->app->alias(MailSender::class, MailTransport::class);
    }

    /**
     * Adds a `kerioconnect` transport to Laravel's mail manager, so `MAIL_MAILER=kerioconnect`
     * (or any mailer with `'transport' => 'kerioconnect'`) sends through Kerio. Values in
     * the mailer's own config win; blank ones fall back to `kerioconnect.smtp`.
     */
    private function registerLaravelMailTransport(): void
    {
        $this->callAfterResolving('mail.manager', function (MailManager $manager, Container $app): void {
            $manager->extend('kerioconnect', fn (array $config = []) => KerioTransportFactory::make(
                $config,
                (array) $app['config']->get('kerioconnect.smtp', []),
            ));
        });
    }

    private function registerManager(): void
    {
        $this->app->singleton(KerioConnectManager::class, fn (Container $app) => new KerioConnectManager($app));

        // Short alias, so `app('kerioconnect')` keeps working next to the facade.
        $this->app->alias(KerioConnectManager::class, 'kerioconnect');
    }

    /**
     * Uses the store named in `kerioconnect.cache_store`, falling back to the application
     * default. Sessions and domain ids are shared state, so a shared store (redis, file,
     * database) is what you want in production — not `array`.
     */
    private function cacheStore(Container $app): Repository
    {
        $store = $app['config']->get('kerioconnect.cache_store');

        return $app->make('cache')->store($store);
    }

    private function registerAboutCommand(): void
    {
        if (! class_exists(AboutCommand::class)) {
            return;
        }

        AboutCommand::add('Kerio Connect', fn () => [
            'Admin API' => $this->app['config']->get('kerioconnect.base_url') ?: 'NOT CONFIGURED',
            'SMTP host' => $this->app['config']->get('kerioconnect.smtp.host') ?: 'NOT CONFIGURED',
            'Default domain' => $this->app['config']->get('kerioconnect.default_domain') ?: '-',
        ]);
    }

    /**
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [
            self::HTTP_CLIENT,
            'kerioconnect',
            JsonRpcClient::class,
            RpcClient::class,
            MailboxManager::class,
            MailboxProvisioner::class,
            MailSender::class,
            MailTransport::class,
            KerioConnectManager::class,
        ];
    }
}
