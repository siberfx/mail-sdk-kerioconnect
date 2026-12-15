<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Admin JSON-RPC endpoint
    |--------------------------------------------------------------------------
    |
    | Base URL of the Kerio Connect administration interface, used for mailbox
    | provisioning. The package appends "/admin/api/jsonrpc/" itself, so configure
    | only scheme, host and admin port (4040 by default).
    |
    */

    'base_url' => env('KERIOCONNECT_BASE_URL'),

    'verify_tls' => (bool) env('KERIOCONNECT_VERIFY_TLS', true),

    'timeout' => (float) env('KERIOCONNECT_TIMEOUT', 10),

    /*
    |--------------------------------------------------------------------------
    | Administrator credentials
    |--------------------------------------------------------------------------
    |
    | An account with Users/Domains management rights. The built-in "administrator"
    | works; note that it has no mailbox of its own and therefore cannot be used for
    | SMTP submission below.
    |
    */

    'admin' => [
        'username' => env('KERIOCONNECT_ADMIN_USERNAME', 'administrator'),
        'password' => env('KERIOCONNECT_ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Session cache
    |--------------------------------------------------------------------------
    |
    | How long a JSON-RPC session token stays cached before a proactive re-login,
    | and which cache store holds it. Leave the store null to use the application
    | default; use a shared store (redis/file/database) in production so workers
    | reuse one session instead of each opening their own.
    |
    */

    'token_ttl' => (int) env('KERIOCONNECT_TOKEN_TTL', 600),

    'cache_store' => env('KERIOCONNECT_CACHE_STORE'),

    /*
    |--------------------------------------------------------------------------
    | SMTP submission
    |--------------------------------------------------------------------------
    |
    | The mailbox this application authenticates with when sending. The From address
    | must be an address of that mailbox (its login address or an alias), otherwise
    | Kerio rejects the message with "553 5.1.8" — see mailboxes()->addEmailAddress().
    |
    */

    'smtp' => [
        'host' => env('KERIOCONNECT_SMTP_HOST'),
        'port' => (int) env('KERIOCONNECT_SMTP_PORT', 587),
        'encryption' => env('KERIOCONNECT_SMTP_ENCRYPTION', 'tls'),
        'username' => env('KERIOCONNECT_SMTP_USERNAME'),
        'password' => env('KERIOCONNECT_SMTP_PASSWORD'),
        'from_address' => env('KERIOCONNECT_SMTP_FROM_ADDRESS'),
        'from_name' => env('KERIOCONNECT_SMTP_FROM_NAME', env('APP_NAME')),
    ],

    /*
    |--------------------------------------------------------------------------
    | IMAP (receiving)
    |--------------------------------------------------------------------------
    |
    | Where an application's inbox or CRM sync reads mailboxes from. Returned by
    | KerioConnect::imapConnection(); the SDK does not open IMAP connections itself.
    | The host defaults to the SMTP host.
    |
    */

    'imap' => [
        'host' => env('KERIOCONNECT_IMAP_HOST', env('KERIOCONNECT_SMTP_HOST')),
        'port' => (int) env('KERIOCONNECT_IMAP_PORT', 993),
        'encryption' => env('KERIOCONNECT_IMAP_ENCRYPTION', 'ssl'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default domain
    |--------------------------------------------------------------------------
    |
    | Optional convenience value for applications that provision within a single
    | Kerio domain. The SDK never reads it implicitly — pass the domain explicitly.
    |
    */

    'default_domain' => env('KERIOCONNECT_DEFAULT_DOMAIN'),

];
