<?php

declare(strict_types=1);

namespace Asher;

/**
 * Small internal helpers shared across the SDK. Not part of the public API
 * surface beyond what resource classes and models need.
 *
 * @internal
 */
final class Util
{
    private function __construct()
    {
        // Static-only.
    }

    /**
     * Generate an RFC 4122 version 4 (random) UUID, used to auto-populate the
     * `Idempotency-Key` header on mutating requests. Hand-rolled from
     * {@see random_bytes()} so the SDK doesn't need a UUID dependency.
     */
    public static function uuid4(): string
    {
        $bytes = random_bytes(16);

        // Set the 4 most significant bits of byte 6 to 0100 (version 4).
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        // Set the 2 most significant bits of byte 8 to 10 (RFC 4122 variant).
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        $hex = bin2hex($bytes);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12),
        );
    }

    /**
     * Parse an ISO-8601 datetime string returned by the API into a
     * {@see \DateTimeImmutable}, or null when the source value is null/empty.
     */
    public static function parseDateTime(mixed $value): ?\DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        return new \DateTimeImmutable((string) $value);
    }

    /**
     * Parse a nullable float from a mixed API response value.
     */
    public static function nullableFloat(mixed $value): ?float
    {
        return $value === null ? null : (float) $value;
    }

    /**
     * Parse a nullable int from a mixed API response value.
     */
    public static function nullableInt(mixed $value): ?int
    {
        return $value === null ? null : (int) $value;
    }

    /**
     * Parse a nullable string from a mixed API response value.
     */
    public static function nullableString(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
