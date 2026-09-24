<?php

declare(strict_types=1);

namespace Siberfx\MailSdkKerioConnect\Contracts;

use Siberfx\MailSdkKerioConnect\Exceptions\KerioConnectException;

/**
 * Low-level access to the Kerio Connect admin JSON-RPC API.
 *
 * Type-hint this contract (not the concrete client) when you need to call an API
 * method that has no dedicated wrapper yet — the container resolves it for you.
 */
interface RpcClient
{
    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed> the "result" object of the RPC response
     *
     * @throws KerioConnectException
     */
    public function call(string $method, array $params = []): array;
}
