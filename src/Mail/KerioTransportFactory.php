<?php

declare(strict_types=1);

namespace Siberfx\MailSdkKerioConnect\Mail;

use Siberfx\MailSdkKerioConnect\Exceptions\KerioConnectException;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Transport\TransportInterface;

/**
 * Builds the Symfony transport behind Laravel's `kerioconnect` mail transport.
 *
 * With it, all of an application's mail (Mailables, notifications, `Mail::raw()`) goes
 * through Kerio Connect without the calling code knowing. Each mailer in
 * `config/mail.php` may override host, port, encryption, username and password; anything
 * missing or blank there falls back to `config('kerioconnect.smtp')`.
 */
final class KerioTransportFactory
{
    /**
     * @param  array<string, mixed>  $mailerConfig  The mailer's entry in `config/mail.php`.
     * @param  array<string, mixed>  $defaults  `config('kerioconnect.smtp')`.
     *
     * @throws KerioConnectException When the host or the credentials are missing.
     */
    public static function make(array $mailerConfig, array $defaults): TransportInterface
    {
        $pick = static fn (string $key, mixed $fallback = null): mixed => ($mailerConfig[$key] ?? null) !== null && $mailerConfig[$key] !== ''
            ? $mailerConfig[$key]
            : ($defaults[$key] ?? $fallback);

        $host = (string) $pick('host', '');
        if ($host === '') {
            throw new KerioConnectException('KerioConnect: no SMTP host configured (KERIOCONNECT_SMTP_HOST).');
        }

        $username = $pick('username');
        $password = $pick('password');
        if ($username === null || $password === null) {
            throw new KerioConnectException('KerioConnect: SMTP username or password missing (KERIOCONNECT_SMTP_USERNAME/PASSWORD); Kerio does not allow anonymous submission.');
        }

        return Transport::fromDsn(SmtpDsn::build(
            host: $host,
            port: (int) $pick('port', 587),
            encryption: $pick('encryption', 'tls'),
            username: (string) $username,
            password: (string) $password,
        ));
    }
}
