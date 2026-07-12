<?php

declare(strict_types=1);

namespace Asher\Exception;

/**
 * Base class for every exception raised by the Asher SDK.
 *
 * The server-provided error message is available via the built-in
 * {@see \Exception::getMessage()} (aliased here as {@see self::getAsherMessage()}
 * for clarity at call sites). {@see self::getStatusCode()} and {@see self::getBody()}
 * expose the raw HTTP status and decoded JSON body when the error originated from
 * an API response.
 */
class AsherException extends \Exception
{
    /**
     * @param array<string, mixed> $body Raw decoded JSON response body, if any.
     */
    public function __construct(
        string $message,
        private readonly ?int $statusCode = null,
        private readonly array $body = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /**
     * The HTTP status code that produced this error, if any (null for
     * connection-level failures that never received a response).
     */
    public function getStatusCode(): ?int
    {
        return $this->statusCode;
    }

    /**
     * Alias for {@see \Exception::getMessage()}. Provided so call sites reading
     * SDK code can tell at a glance this is the server's error message rather
     * than some other exception's message.
     */
    public function getAsherMessage(): string
    {
        return $this->getMessage();
    }

    /**
     * The raw, decoded JSON response body, if any.
     *
     * @return array<string, mixed>
     */
    public function getBody(): array
    {
        return $this->body;
    }
}
