<?php

declare(strict_types=1);

namespace Siberfx\MailSdkKerioConnect\Mail;

/**
 * Builds the Symfony Mailer DSN for Kerio SMTP submission.
 *
 * `smtps://` means implicit TLS from the first byte (port 465, or `encryption=ssl`);
 * `smtp://` means a plaintext connect with an opportunistic STARTTLS upgrade (ports
 * 587/25), which is what Kerio expects on 587. Never force `EsmtpTransport`'s own `$tls`
 * flag by hand: that means wrapped TLS and breaks STARTTLS on 587.
 *
 * Credentials are left out when either the username or the password is null or empty.
 */
final class SmtpDsn
{
    public static function build(string $host, int $port, ?string $encryption, ?string $username, ?string $password): string
    {
        $scheme = ($encryption === 'tls' && $port === 465) || $encryption === 'ssl' ? 'smtps' : 'smtp';

        $auth = '';
        if ($username !== null && $username !== '' && $password !== null && $password !== '') {
            $auth = rawurlencode($username).':'.rawurlencode($password).'@';
        }

        return "{$scheme}://{$auth}{$host}:{$port}";
    }
}
