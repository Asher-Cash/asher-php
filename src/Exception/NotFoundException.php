<?php

declare(strict_types=1);

namespace Asher\Exception;

/**
 * Thrown when the API responds 404 — the requested resource does not exist.
 */
final class NotFoundException extends AsherException
{
}
