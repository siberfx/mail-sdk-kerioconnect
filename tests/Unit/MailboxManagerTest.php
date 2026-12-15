<?php

declare(strict_types=1);

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Siberfx\MailSdkKerioConnect\Contracts\RpcClient;
use Siberfx\MailSdkKerioConnect\Exceptions\KerioConnectException;
use Siberfx\MailSdkKerioConnect\Mailboxes\MailboxManager;

/**
 * An RpcClient that answers from a closure and records every call.
 */
final class FakeRpcClient implements RpcClient
{
    /** @var array<int, array{0: string, 1: array<string, mixed>}> */
    public array $calls = [];

    /** @param  Closure(string, array<string, mixed>): array<string, mixed>  $answer */
    public function __construct(private readonly Closure $answer) {}

    public function call(string $method, array $params = []): array
    {
        $this->calls[] = [$method, $params];

        return ($this->answer)($method, $params);
    }

    /** @return array<string, mixed> */
    public function paramsOf(string $method): array
    {
        return array_values(array_filter($this->calls, fn (array $c) => $c[0] === $method))[0][1];
    }

    public function countOf(string $method): int
    {
        return count(array_filter($this->calls, fn (array $c) => $c[0] === $method));
    }
}

/**
 * @param  array<int, array<string, mixed>>  $users  What `Users.get` returns for example.com.
 */
function kerioServer(array $users): FakeRpcClient
{
    return new FakeRpcClient(fn (string $method) => match ($method) {
        'Domains.get' => ['list' => [['id' => 'dom-1', 'name' => 'example.com']]],
        'Users.get' => ['list' => $users],
        'Users.create' => ['errors' => []],
        'Users.set' => [],
        default => throw new LogicException("unexpected call in test: {$method}"),
    });
}

function mailboxUser(string $login, array $aliases = []): array
{
    return ['id' => 'u-1', 'loginName' => $login, 'fullName' => ucfirst($login), 'isEnabled' => true, 'emailAddresses' => $aliases];
}

function mailboxes(RpcClient $client): MailboxManager
{
    return new MailboxManager($client, new Repository(new ArrayStore));
}

it('reports existence by login, case-insensitively', function () {
    $manager = mailboxes(kerioServer([mailboxUser('info')]));

    expect($manager->exists('example.com', 'operations'))->toBeFalse()
        ->and($manager->exists('example.com', 'info'))->toBeTrue()
        ->and($manager->exists('example.com', 'INFO'))->toBeTrue();
});

it('throws instead of silently overwriting an existing mailbox', function () {
    mailboxes(kerioServer([mailboxUser('operations')]))->create('example.com', 'operations', 'pw', 'Ops');
})->throws(KerioConnectException::class, 'already exists');

it('sends the correct Users.create payload', function () {
    $server = kerioServer([]);

    mailboxes($server)->create('example.com', 'newbox', 'pw123', 'New Box');

    expect($server->paramsOf('Users.create'))->toBe([
        'users' => [[
            'loginName' => 'newbox',
            'domainId' => 'dom-1',
            'fullName' => 'New Box',
            'password' => 'pw123',
            'isEnabled' => true,
            'dataSource' => 'Internal',
        ]],
    ]);
});

it('appends an email address to the existing list as plain strings', function () {
    $server = kerioServer([mailboxUser('operations', ['existing'])]);

    mailboxes($server)->addEmailAddress('example.com', 'operations', 'noreply');

    $params = $server->paramsOf('Users.set');
    expect($params['pattern']['emailAddresses'])->toBe(['existing', 'noreply'])
        ->and($params['userIds'])->toBe(['u-1']);
});

it('adds an email address idempotently', function () {
    $server = kerioServer([mailboxUser('operations', ['noreply'])]);

    mailboxes($server)->addEmailAddress('example.com', 'operations', 'noreply');

    expect($server->countOf('Users.set'))->toBe(0);
});

it('fails loudly on an unknown domain', function () {
    mailboxes(kerioServer([]))->list('other.test');
})->throws(KerioConnectException::class, 'domain other.test not found');
