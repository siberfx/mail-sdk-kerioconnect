<?php

declare(strict_types=1);

use Siberfx\MailSdkKerioConnect\Tests\TestCase;

/*
| Unit tests run as plain Pest closures; feature tests boot a Laravel container
| through Testbench with the package provider registered.
*/

pest()->extend(TestCase::class)->in('Feature');
