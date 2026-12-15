<?php

declare(strict_types=1);

namespace Siberfx\MailSdkKerioConnect\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Siberfx\MailSdkKerioConnect\Facades\KerioConnect;
use Siberfx\MailSdkKerioConnect\KerioConnectServiceProvider;

abstract class TestCase extends Orchestra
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
        $app['config']->set('kerioconnect.smtp.username', 'noreply@example.com');
        $app['config']->set('kerioconnect.smtp.password', 'secret');
        $app['config']->set('kerioconnect.smtp.from_address', 'noreply@example.com');
    }
}
