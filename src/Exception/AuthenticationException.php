<?php

declare(strict_types=1);

namespace Asher\Exception;

/**
 * Thrown when the API responds 401 — the secret key is missing, malformed,
 * or invalid/inactive.
 */
final class AuthenticationException extends AsherException
{
}
