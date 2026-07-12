<?php

declare(strict_types=1);

namespace Asher\Exception;

/**
 * Thrown for any non-2xx API response that doesn't map to a more specific
 * exception type (401/403/404/400/422/429).
 */
final class ApiException extends AsherException
{
}
