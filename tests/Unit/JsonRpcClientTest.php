<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Siberfx\MailSdkKerioConnect\Exceptions\KerioConnectException;
use Siberfx\MailSdkKerioConnect\Support\JsonRpcClient;

function rpcClient(MockHandler $mock): JsonRpcClient
{
    return new JsonRpcClient(
        http: new Client(['handler' => HandlerStack::create($mock)]),
        cache: new Repository(new ArrayStore),
        baseUrl: 'https://mail.example.com:4040',
        adminUsername: 'administrator',
        adminPassword: 'secret',
        tokenTtl: 600,
    );
}

/**
 * @param  array<string, mixed>  $body  `result` or `error`.
 * @param  array<string, string>  $headers
 */
function rpcResponse(int $id, array $body, array $headers = []): Response
{
    return new Response(200, $headers, (string) json_encode(['jsonrpc' => '2.0', 'id' => $id] + $body));
}

it('logs in once and reuses the cached session for a second call', function () {
    $mock = new MockHandler([
        rpcResponse(1, ['result' => ['token' => 'tok-1']], ['Set-Cookie' => 'JSESSIONID=abc123; Path=/']),
        rpcResponse(2, ['result' => ['list' => ['first-call']]]),
        rpcResponse(3, ['result' => ['list' => ['second-call']]]),
    ]);
    $client = rpcClient($mock);

    $first = $client->call('Users.get', ['domainId' => 'x']);
    $second = $client->call('Users.get', ['domainId' => 'x']);

    // Three HTTP calls: 1 login + 2 data calls, no second login.
    expect($first['list'])->toBe(['first-call'])
        ->and($second['list'])->toBe(['second-call'])
        ->and($mock)->toHaveCount(0);
});

it('re-logs in exactly once and retries after a session error', function () {
    $mock = new MockHandler([
        rpcResponse(1, ['result' => ['token' => 'tok-stale']], ['Set-Cookie' => 'JSESSIONID=stale']),
        rpcResponse(2, ['error' => ['code' => -32001, 'message' => 'Invalid session']]),
        rpcResponse(3, ['result' => ['token' => 'tok-fresh']], ['Set-Cookie' => 'JSESSIONID=fresh']),
        rpcResponse(4, ['result' => ['list' => ['ok']]]),
    ]);

    $result = rpcClient($mock)->call('Users.get', ['domainId' => 'x']);

    expect($result['list'])->toBe(['ok'])
        ->and($mock)->toHaveCount(0);
});

it('throws on a non-session rpc error without retrying login', function () {
    $mock = new MockHandler([
        rpcResponse(1, ['result' => ['token' => 'tok-1']], ['Set-Cookie' => 'JSESSIONID=abc']),
        rpcResponse(2, ['error' => ['code' => -32602, 'message' => 'Invalid params.']]),
    ]);

    rpcClient($mock)->call('Users.get', ['domainId' => 'x']);
})->throws(KerioConnectException::class, 'Invalid params.');

it('throws on batch item errors even without a top-level rpc error', function () {
    $mock = new MockHandler([
        rpcResponse(1, ['result' => ['token' => 'tok-1']], ['Set-Cookie' => 'JSESSIONID=abc']),
        rpcResponse(2, ['result' => [
            'errors' => [['inputIndex' => 0, 'message' => 'User already exists']],
            'result' => [],
        ]]),
    ]);

    rpcClient($mock)->call('Users.create', ['users' => [['loginName' => 'dup']]]);
})->throws(KerioConnectException::class, 'User already exists');
