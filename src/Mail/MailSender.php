<?php

declare(strict_types=1);

namespace Siberfx\MailSdkKerioConnect\Mail;

use Siberfx\MailSdkKerioConnect\Contracts\MailTransport;
use Siberfx\MailSdkKerioConnect\Exceptions\KerioConnectException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Sends mail straight over SMTP-AUTH to Kerio Connect, on its own Symfony Mailer instance
 * and deliberately separate from Laravel's `mail` config and `Mail` facade — so an
 * application can send through Kerio without touching its existing mailers or Mailables.
 */
final class MailSender implements MailTransport
{
    public function __construct(
        private readonly string $host,
        private readonly int $port,
        private readonly ?string $encryption,
        private readonly ?string $username,
        private readonly ?string $password,
        private readonly ?string $fromAddress,
        private readonly ?string $fromName,
    ) {}

    /**
     * @param  string|array<int, string>  $to
     * @param  array{from?: string, fromName?: string, replyTo?: string, cc?: string|array<int,string>, bcc?: string|array<int,string>}  $options
     */
    public function send(string|array $to, string $subject, string $htmlBody, array $options = []): void
    {
        $email = (new Email)
            ->subject($subject)
            ->html($htmlBody);

        $email->from($this->resolveFrom($options));

        foreach ((array) $to as $recipient) {
            $email->addTo($recipient);
        }
        foreach ((array) ($options['cc'] ?? []) as $recipient) {
            $email->addCc($recipient);
        }
        foreach ((array) ($options['bcc'] ?? []) as $recipient) {
            $email->addBcc($recipient);
        }
        if (isset($options['replyTo'])) {
            $email->addReplyTo($options['replyTo']);
        }

        $this->sendRaw($email);
    }

    /**
     * Sends a fully composed Symfony `Email` — use this for attachments, text parts,
     * custom headers, or anything `send()` does not expose.
     */
    public function sendRaw(Email $email): void
    {
        try {
            $this->mailer()->send($email);
        } catch (TransportExceptionInterface $e) {
            throw new KerioConnectException("KerioConnect mail delivery failed: {$e->getMessage()}", previous: $e);
        }
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function resolveFrom(array $options): Address
    {
        $address = $options['from'] ?? $this->fromAddress;
        if ($address === null) {
            throw new KerioConnectException('KerioConnect: no From address configured (set KERIOCONNECT_SMTP_FROM_ADDRESS or pass options[from]).');
        }

        $name = $options['fromName'] ?? $this->fromName ?? '';

        return new Address($address, $name);
    }

    private function mailer(): Mailer
    {
        return new Mailer(Transport::fromDsn($this->dsn()));
    }

    private function dsn(): string
    {
        return SmtpDsn::build($this->host, $this->port, $this->encryption, $this->username, $this->password);
    }
}
