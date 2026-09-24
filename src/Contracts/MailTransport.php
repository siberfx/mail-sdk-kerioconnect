<?php

declare(strict_types=1);

namespace Siberfx\MailSdkKerioConnect\Contracts;

use Siberfx\MailSdkKerioConnect\Exceptions\KerioConnectException;
use Symfony\Component\Mime\Email;

/**
 * Sending mail through Kerio Connect's SMTP submission endpoint.
 *
 * Type-hint this contract to have the configured sender injected into your own classes.
 */
interface MailTransport
{
    /**
     * @param  string|array<int, string>  $to
     * @param  array{from?: string, fromName?: string, replyTo?: string, cc?: string|array<int,string>, bcc?: string|array<int,string>}  $options
     *
     * @throws KerioConnectException
     */
    public function send(string|array $to, string $subject, string $htmlBody, array $options = []): void;

    /**
     * @throws KerioConnectException
     */
    public function sendRaw(Email $email): void;
}
