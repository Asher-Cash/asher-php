<?php

declare(strict_types=1);

namespace Asher;

use Asher\Exception\ApiException;
use Asher\Exception\AuthenticationException;
use Asher\Exception\ConnectionException;
use Asher\Exception\InvalidRequestException;
use Asher\Exception\NotFoundException;
use Asher\Exception\PermissionException;
use Asher\Exception\RateLimitException;

/**
 * Thin cURL-based HTTP transport used by every resource service. Handles
 * auth headers, JSON (de)serialization, retries with backoff, and mapping
 * non-2xx responses onto the SDK's typed exception hierarchy.
 *
 * @internal Use {@see Client} and its resource services instead of this
 *           class directly.
 */
final class HttpClient
{
    private const USER_AGENT = 'asher-php/1.0.0';

    private const RETRYABLE_STATUSES = [429, 500, 502, 503, 504];

    private const BASE_DELAY_SECONDS = 0.5;

    private const MAX_DELAY_SECONDS = 8.0;

    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly int $maxRetries = 2,
        private readonly int $timeout = 30,
    ) {
    }

    /**
     * Perform a request whose successful response body is a JSON object.
     *
     * @param array<string, mixed> $query
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>
     */
    public function requestJson(
        string $method,
        string $path,
        array $query = [],
        ?array $body = null,
        ?string $idempotencyKey = null,
    ): array {
        $raw = $this->execute($method, $path, $query, $body, $idempotencyKey);
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Perform a request whose successful response body is opaque (e.g. the
     * CSV export endpoint) and should be returned as-is.
     *
     * @param array<string, mixed> $query
     */
    public function requestRaw(string $method, string $path, array $query = []): string
    {
        return $this->execute($method, $path, $query, null, null);
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed>|null $body
     */
    private function execute(
        string $method,
        string $path,
        array $query,
        ?array $body,
        ?string $idempotencyKey,
    ): string {
        $url = rtrim($this->baseUrl, '/') . $path;
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }

        $headers = [
            'Authorization: Bearer ' . $this->apiKey,
            'Accept: application/json',
            'User-Agent: ' . self::USER_AGENT,
        ];

        $payload = null;
        if ($body !== null) {
            $payload = json_encode($body, JSON_THROW_ON_ERROR);
            $headers[] = 'Content-Type: application/json';
        }
        if ($idempotencyKey !== null) {
            $headers[] = 'Idempotency-Key: ' . $idempotencyKey;
        }

        $maxAttempts = $this->maxRetries + 1;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            [$errno, $error, $status, $responseBody, $responseHeaders] = $this->curlOnce($method, $url, $headers, $payload);

            if ($errno !== 0) {
                if ($attempt < $maxAttempts) {
                    $this->sleepBackoff($attempt, null);
                    continue;
                }

                throw new ConnectionException(sprintf(
                    'Could not connect to the Asher API after %d attempt(s): %s',
                    $attempt,
                    $error,
                ));
            }

            if (in_array($status, self::RETRYABLE_STATUSES, true) && $attempt < $maxAttempts) {
                $this->sleepBackoff($attempt, $this->retryAfterSeconds($status, $responseBody, $responseHeaders));
                continue;
            }

            if ($status < 200 || $status >= 300) {
                $this->throwForStatus($status, $responseBody);
            }

            return $responseBody;
        }

        // Unreachable: the loop above always either returns or throws.
        throw new ConnectionException('Exhausted retries without receiving a usable response.');
    }

    /**
     * @param array<int, string> $headers
     * @return array{0: int, 1: string, 2: int, 3: string, 4: array<string, string>}
     */
    private function curlOnce(string $method, string $url, array $headers, ?string $payload): array
    {
        $ch = curl_init();
        $responseHeaders = [];

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => $this->timeout,
            CURLOPT_HEADERFUNCTION => static function ($curlHandle, string $headerLine) use (&$responseHeaders): int {
                $length = strlen($headerLine);
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }

                return $length;
            },
        ]);

        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        }

        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $status = $errno === 0 ? (int) curl_getinfo($ch, CURLINFO_HTTP_CODE) : 0;

        // No explicit curl_close(): CurlHandle instances (PHP 8.0+) are closed
        // automatically when garbage collected, and calling it explicitly is
        // deprecated as of PHP 8.5.

        return [$errno, $error, $status, $body === false ? '' : $body, $responseHeaders];
    }

    /**
     * Prefer the server's `retry_after` (from a 429 body, falling back to the
     * `Retry-After` header) over the computed exponential backoff, per spec.
     *
     * @param array<string, string> $headers
     */
    private function retryAfterSeconds(int $status, string $rawBody, array $headers): ?float
    {
        if ($status !== 429) {
            return null;
        }

        $decoded = json_decode($rawBody, true);
        if (is_array($decoded) && isset($decoded['retry_after']) && is_numeric($decoded['retry_after'])) {
            return (float) $decoded['retry_after'];
        }

        if (isset($headers['retry-after']) && is_numeric($headers['retry-after'])) {
            return (float) $headers['retry-after'];
        }

        return null;
    }

    /**
     * Exponential backoff starting at ~0.5s, doubling per attempt, capped at
     * ~8s, with jitter — unless a preferred delay (e.g. server `retry_after`)
     * was supplied, in which case that wins.
     */
    private function sleepBackoff(int $attempt, ?float $preferredSeconds): void
    {
        if ($preferredSeconds !== null) {
            usleep((int) round(max(0.0, $preferredSeconds) * 1_000_000));

            return;
        }

        $capped = min(self::BASE_DELAY_SECONDS * (2 ** ($attempt - 1)), self::MAX_DELAY_SECONDS);
        // Full-ish jitter: somewhere between 50% and 100% of the capped delay.
        $jitterFactor = 0.5 + (random_int(0, 500) / 1000);
        $delay = $capped * $jitterFactor;

        usleep((int) round($delay * 1_000_000));
    }

    private function throwForStatus(int $status, string $rawBody): never
    {
        $decoded = json_decode($rawBody, true);
        $body = is_array($decoded) ? $decoded : [];
        $message = is_string($body['message'] ?? null)
            ? $body['message']
            : sprintf('Asher API request failed with HTTP status %d.', $status);

        throw match (true) {
            $status === 401 => new AuthenticationException($message, $status, $body),
            $status === 403 => new PermissionException($message, $status, $body),
            $status === 404 => new NotFoundException($message, $status, $body),
            $status === 400 || $status === 422 => new InvalidRequestException($message, $status, $body),
            $status === 429 => new RateLimitException($message, $status, $body),
            default => new ApiException($message, $status, $body),
        };
    }
}
