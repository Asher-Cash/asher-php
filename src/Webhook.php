<?php

declare(strict_types=1);

namespace Asher;

use Asher\Exception\SignatureVerificationException;

/**
 * Local (no network) helper for verifying inbound webhook deliveries from
 * Asher and turning them into typed {@see Event} objects.
 *
 * This does not need a {@see Client} instance — call it statically with the
 * raw request body, the `Asher-Signature` header, and your webhook signing
 * secret (from the dashboard).
 */
final class Webhook
{
    private function __construct()
    {
        // Static-only.
    }

    /**
     * Verify a webhook payload's signature and return the decoded event.
     *
     * @param string $payload The exact, raw request body bytes — NOT
     *                        re-serialized JSON. Re-encoding can reorder or
     *                        reformat the JSON and will break verification.
     * @param string $sigHeader The raw `Asher-Signature` header value, shaped
     *                          like `t=1699999999,v1=<hex hmac>`.
     * @param string $secret Your webhook signing secret from the dashboard.
     * @param int $tolerance Maximum allowed age (seconds) of the `t`
     *                       timestamp before the event is rejected as a
     *                       possible replay. Default 300 (5 minutes).
     *
     * @throws SignatureVerificationException If the header is malformed, the
     *         signature doesn't match, the timestamp is outside tolerance,
     *         or the payload isn't valid JSON. The message identifies which
     *         check failed.
     */
    public static function constructEvent(
        string $payload,
        string $sigHeader,
        string $secret,
        int $tolerance = 300,
    ): Event {
        [$timestamp, $signature] = self::parseSignatureHeader($sigHeader);

        $expectedSignature = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);

        if (!hash_equals($expectedSignature, strtolower($signature))) {
            throw new SignatureVerificationException(
                'Signature mismatch: the computed HMAC-SHA256 signature does not match the "v1" value in the Asher-Signature header.',
                $payload,
                $sigHeader,
            );
        }

        $now = time();
        $eventTimestamp = (int) $timestamp;
        if (abs($now - $eventTimestamp) > $tolerance) {
            throw new SignatureVerificationException(
                sprintf(
                    'Timestamp outside tolerance: the event timestamp (%d) is %d second(s) from the current time (%d), which exceeds the %d second tolerance. This may indicate a replayed request.',
                    $eventTimestamp,
                    abs($now - $eventTimestamp),
                    $now,
                    $tolerance,
                ),
                $payload,
                $sigHeader,
            );
        }

        $decoded = json_decode($payload, true);
        if (!is_array($decoded)) {
            throw new SignatureVerificationException(
                'Invalid payload: the request body is not valid JSON, even though the signature matched.',
                $payload,
                $sigHeader,
            );
        }

        return Event::fromArray($decoded);
    }

    /**
     * @return array{0: string, 1: string} [timestamp, signature]
     */
    private static function parseSignatureHeader(string $sigHeader): array
    {
        $timestamp = null;
        $signature = null;

        foreach (explode(',', $sigHeader) as $part) {
            $part = trim($part);
            if (str_starts_with($part, 't=')) {
                $timestamp = substr($part, 2);
            } elseif (str_starts_with($part, 'v1=')) {
                $signature = substr($part, 3);
            }
        }

        if ($timestamp === null || $timestamp === '' || $signature === null || $signature === '') {
            throw new SignatureVerificationException(
                'Malformed signature header: expected the format "t=<timestamp>,v1=<signature>".',
                '',
                $sigHeader,
            );
        }

        if (!ctype_digit($timestamp)) {
            throw new SignatureVerificationException(
                'Malformed signature header: the "t" component is not a valid unix timestamp.',
                '',
                $sigHeader,
            );
        }

        return [$timestamp, $signature];
    }
}
