<?php

declare(strict_types=1);

namespace Asher\Exception;

/**
 * Thrown when the API responds 400 or 422 — the request failed validation.
 *
 * The Asher API returns generic messages for these (e.g. "Bad request."), not
 * field-level errors, so this exception does not attempt to expose per-field
 * validation details.
 */
final class InvalidRequestException extends AsherException
{
}
