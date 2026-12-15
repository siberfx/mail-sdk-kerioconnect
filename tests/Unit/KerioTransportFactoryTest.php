<?php

declare(strict_types=1);

use Siberfx\MailSdkKerioConnect\Exceptions\KerioConnectException;
use Siberfx\MailSdkKerioConnect\Mail\KerioTransportFactory;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

dataset('kerio smtp defaults', [[['host' => 'mail.test', 'port' => 587, 'encryption' => 'tls', 'username' => 'a@x.nl', 'password' => 'secret']]]);

it('builds an smtp transport from defaults', function (array $defaults) {
    $transport = KerioTransportFactory::make([], $defaults);

    expect($transport)->toBeInstanceOf(EsmtpTransport::class)
        ->and($transport->getStream()->getHost())->toBe('mail.test')
        ->and($transport->getStream()->getPort())->toBe(587)
        ->and($transport->getUsername())->toBe('a@x.nl');
})->with('kerio smtp defaults');

it('lets mailer config override defaults, but not with blank values', function (array $defaults) {
    $transport = KerioTransportFactory::make(['host' => 'other.test', 'username' => ''], $defaults);

    expect($transport->getStream()->getHost())->toBe('other.test')
        ->and($transport->getUsername())->toBe('a@x.nl');
})->with('kerio smtp defaults');

it('refuses to build without credentials', function () {
    KerioTransportFactory::make([], ['host' => 'mail.test']);
})->throws(KerioConnectException::class, 'username or password missing');

it('refuses to build without a host', function () {
    KerioTransportFactory::make([], ['username' => 'a', 'password' => 'b']);
})->throws(KerioConnectException::class, 'no SMTP host');
