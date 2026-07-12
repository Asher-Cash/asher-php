<?php

declare(strict_types=1);

namespace Asher\Exception;

/**
 * Thrown when the API responds 403 — the API key does not have the scope
 * required for the requested route.
 */
final class PermissionException extends AsherException
{
}
