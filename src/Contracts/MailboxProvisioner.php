<?php

declare(strict_types=1);

namespace Siberfx\MailSdkKerioConnect\Contracts;

use Siberfx\MailSdkKerioConnect\Exceptions\KerioConnectException;

/**
 * Mailbox (user) provisioning within an existing Kerio Connect domain.
 *
 * Type-hint this contract in your own services and the container will inject the
 * configured implementation — no facade and no manual wiring required.
 */
interface MailboxProvisioner
{
    /**
     * @return array<int, array{id: string, loginName: string, fullName: string, isEnabled: bool, emailAddresses: string[]}>
     */
    public function list(string $domain): array;

    public function exists(string $domain, string $login): bool;

    /**
     * @return array{id: string, loginName: string, fullName: string, isEnabled: bool, emailAddresses: string[]}|null
     */
    public function find(string $domain, string $login): ?array;

    /**
     * @throws KerioConnectException when the login already exists on the domain
     */
    public function create(string $domain, string $login, string $password, string $fullName, bool $isEnabled = true): void;

    public function setEnabled(string $domain, string $login, bool $enabled): void;

    public function setPassword(string $domain, string $login, string $password): void;

    public function addEmailAddress(string $domain, string $login, string $alias): void;
}
