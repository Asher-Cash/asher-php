<?php

declare(strict_types=1);

namespace Asher\Exception;

/**
 * Thrown when no HTTP response was ever received — DNS failure, connection
 * refused, TLS error, timeout, etc. — after all configured retries were
 * exhausted.
 */
final class ConnectionException extends AsherException
{
    public function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, null, [], $previous);
    }
}
