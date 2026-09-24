<?php

declare(strict_types=1);

namespace Siberfx\MailSdkKerioConnect\Exceptions;

/**
 * Thrown when a Kerio Connect session is missing, expired or rejected. The JSON-RPC
 * client catches this internally to re-login exactly once before giving up.
 */
class KerioConnectAuthException extends KerioConnectException {}
