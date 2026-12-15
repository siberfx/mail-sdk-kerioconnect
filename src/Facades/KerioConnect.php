<?php

declare(strict_types=1);

namespace Siberfx\MailSdkKerioConnect\Facades;

use Illuminate\Support\Facades\Facade;
use Siberfx\MailSdkKerioConnect\Contracts\MailboxProvisioner;
use Siberfx\MailSdkKerioConnect\Contracts\MailTransport;
use Siberfx\MailSdkKerioConnect\Contracts\RpcClient;
use Siberfx\MailSdkKerioConnect\KerioConnectManager;

/**
 * @method static MailboxProvisioner mailboxes()
 * @method static MailTransport mail()
 * @method static RpcClient client()
 * @method static array{host: string, port: int, encryption: string, username: string, password: string} imapConnection(string $username, string $password)
 *
 * @see KerioConnectManager
 */
class KerioConnect extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return KerioConnectManager::class;
    }
}
