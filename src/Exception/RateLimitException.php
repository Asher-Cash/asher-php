<?php

declare(strict_types=1);

namespace Asher\Exception;

/**
 * Thrown when the API responds 429 — the SDK's automatic retries (if any)
 * were exhausted while still being rate limited.
 */
final class RateLimitException extends AsherException
{
    /**
     * The `retry_after` value (seconds) from the 429 response body, when present.
     */
    public function getRetryAfter(): ?float
    {
        $value = $this->getBody()['retry_after'] ?? null;

        return is_numeric($value) ? (float) $value : null;
    }
}
