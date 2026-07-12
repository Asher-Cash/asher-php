<?php

declare(strict_types=1);

namespace Asher\Exception;

/**
 * Thrown by {@see \Asher\Webhook::constructEvent()} when a webhook payload
 * fails signature verification — malformed header, signature mismatch, or an
 * expired timestamp. The message indicates exactly which check failed.
 */
final class SignatureVerificationException extends AsherException
{
    public function __construct(
        string $message,
        private readonly string $payload = '',
        private readonly string $sigHeader = '',
    ) {
        parent::__construct($message, null, []);
    }

    /**
     * The raw payload that failed verification.
     */
    public function getPayload(): string
    {
        return $this->payload;
    }

    /**
     * The raw `Asher-Signature` header value that failed verification.
     */
    public function getSigHeader(): string
    {
        return $this->sigHeader;
    }
}
