<?php

declare(strict_types=1);

use Siberfx\MailSdkKerioConnect\Mail\SmtpDsn;

it('uses the plain smtp scheme for 587 starttls', function () {
    expect(SmtpDsn::build('mail.test', 587, 'tls', 'u@x.nl', 'p:w'))
        ->toBe('smtp://u%40x.nl:p%3Aw@mail.test:587');
});

it('uses implicit tls on 465', function () {
    expect(SmtpDsn::build('mail.test', 465, 'tls', null, null))->toBe('smtps://mail.test:465');
});

it('uses implicit tls for explicit ssl', function () {
    expect(SmtpDsn::build('mail.test', 2465, 'ssl', 'u', 'p'))->toStartWith('smtps://');
});

it('leaves empty credentials out', function () {
    expect(SmtpDsn::build('mail.test', 25, null, '', ''))->toBe('smtp://mail.test:25');
});
