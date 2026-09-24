<?php

declare(strict_types=1);

namespace Siberfx\MailSdkKerioConnect\Tests\Unit;

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use LogicException;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Siberfx\MailSdkKerioConnect\Contracts\RpcClient;
use Siberfx\MailSdkKerioConnect\Exceptions\KerioConnectException;
use Siberfx\MailSdkKerioConnect\Mailboxes\MailboxManager;

final class MailboxManagerTest extends TestCase
{
    private RpcClient&Stub $client;

    private MailboxManager $manager;

    protected function setUp(): void
    {
        $this->client = $this->createStub(RpcClient::class);
        $this->manager = new MailboxManager($this->client, new Repository(new ArrayStore));
    }

    public function test_exists_is_false_when_the_login_is_not_in_the_users_list(): void
    {
        $this->client->method('call')->willReturnCallback(function (string $method) {
            return match ($method) {
                'Domains.get' => ['list' => [['id' => 'dom-1', 'name' => 'example.com']]],
                'Users.get' => ['list' => [['id' => 'u-1', 'loginName' => 'info', 'fullName' => 'Info', 'isEnabled' => true, 'emailAddresses' => []]]],
                default => throw new LogicException("unexpected call in test: {$method}"),
            };
        });

        self::assertFalse($this->manager->exists('example.com', 'operations'));
        self::assertTrue($this->manager->exists('example.com', 'info'));
        // Login comparison must be case-insensitive.
        self::assertTrue($this->manager->exists('example.com', 'INFO'));
    }

    public function test_create_throws_instead_of_silently_overwriting_an_existing_mailbox(): void
    {
        $this->client->method('call')->willReturnCallback(function (string $method) {
            return match ($method) {
                'Domains.get' => ['list' => [['id' => 'dom-1', 'name' => 'example.com']]],
                'Users.get' => ['list' => [['id' => 'u-1', 'loginName' => 'operations', 'fullName' => 'Ops', 'isEnabled' => true, 'emailAddresses' => []]]],
                default => throw new LogicException("unexpected call in test: {$method}"),
            };
        });

        $this->expectException(KerioConnectException::class);
        $this->expectExceptionMessage('already exists');

        $this->manager->create('example.com', 'operations', 'pw', 'Ops');
    }

    public function test_create_sends_the_correct_users_create_payload(): void
    {
        $calls = [];
        $this->client->method('call')->willReturnCallback(function (string $method, array $params) use (&$calls) {
            $calls[] = [$method, $params];

            return match ($method) {
                'Domains.get' => ['list' => [['id' => 'dom-1', 'name' => 'example.com']]],
                'Users.get' => ['list' => []],
                'Users.create' => ['errors' => []],
                default => throw new LogicException("unexpected call in test: {$method}"),
            };
        });

        $this->manager->create('example.com', 'newbox', 'pw123', 'New Box');

        $createCall = array_values(array_filter($calls, fn ($c) => $c[0] === 'Users.create'))[0];

        self::assertSame([
            'users' => [[
                'loginName' => 'newbox',
                'domainId' => 'dom-1',
                'fullName' => 'New Box',
                'password' => 'pw123',
                'isEnabled' => true,
                'dataSource' => 'Internal',
            ]],
        ], $createCall[1]);
    }

    public function test_add_email_address_appends_to_the_existing_list_as_plain_strings(): void
    {
        $calls = [];
        $this->client->method('call')->willReturnCallback(function (string $method, array $params) use (&$calls) {
            $calls[] = [$method, $params];

            return match ($method) {
                'Domains.get' => ['list' => [['id' => 'dom-1', 'name' => 'example.com']]],
                'Users.get' => ['list' => [[
                    'id' => 'u-1', 'loginName' => 'operations', 'fullName' => 'Ops',
                    'isEnabled' => true, 'emailAddresses' => ['existing'],
                ]]],
                'Users.set' => [],
                default => throw new LogicException("unexpected call in test: {$method}"),
            };
        });

        $this->manager->addEmailAddress('example.com', 'operations', 'noreply');

        $setCall = array_values(array_filter($calls, fn ($c) => $c[0] === 'Users.set'))[0];

        self::assertSame(['existing', 'noreply'], $setCall[1]['pattern']['emailAddresses']);
        self::assertSame(['u-1'], $setCall[1]['userIds']);
    }

    public function test_add_email_address_is_idempotent(): void
    {
        $setCalls = 0;
        $this->client->method('call')->willReturnCallback(function (string $method, array $params) use (&$setCalls) {
            if ($method === 'Users.set') {
                $setCalls++;
            }

            return match ($method) {
                'Domains.get' => ['list' => [['id' => 'dom-1', 'name' => 'example.com']]],
                'Users.get' => ['list' => [[
                    'id' => 'u-1', 'loginName' => 'operations', 'fullName' => 'Ops',
                    'isEnabled' => true, 'emailAddresses' => ['noreply'],
                ]]],
                'Users.set' => [],
                default => throw new LogicException("unexpected call in test: {$method}"),
            };
        });

        $this->manager->addEmailAddress('example.com', 'operations', 'noreply');

        self::assertSame(0, $setCalls, 'no Users.set is needed when the alias is already present');
    }

    public function test_an_unknown_domain_fails_loudly(): void
    {
        $this->client->method('call')->willReturn(['list' => [['id' => 'dom-1', 'name' => 'example.com']]]);

        $this->expectException(KerioConnectException::class);
        $this->expectExceptionMessage('domain other.test not found');

        $this->manager->list('other.test');
    }
}
