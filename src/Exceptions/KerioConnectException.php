<?php

declare(strict_types=1);

namespace Siberfx\MailSdkKerioConnect\Exceptions;

use RuntimeException;

class KerioConnectException extends RuntimeException
{
    /**
     * @param  array<int, array{message: string}>|null  $errors  Per-item errors from a batch call (e.g. Users.create).
     */
    public static function fromRpcError(string $method, int $code, string $message, ?array $errors = null): self
    {
        $suffix = $errors ? ' — '.implode('; ', array_column($errors, 'message')) : '';

        return new self("KerioConnect {$method} failed ({$code}): {$message}{$suffix}");
    }
}
