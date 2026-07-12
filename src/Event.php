<?php

declare(strict_types=1);

namespace Asher;

/**
 * A verified webhook event, as returned by {@see Webhook::constructEvent()}.
 *
 * `data` is intentionally a loosely-typed array rather than a discriminated
 * union of per-type classes — its shape varies by `type` (see the API spec /
 * README for the `payment.succeeded` / `payment.failed` / `invoice.paid` /
 * `ping` shapes), and PHP has no first-class union-by-tag typing that would
 * make a stronger model worthwhile here.
 */
final class Event
{
    /**
     * @param array<string, mixed> $data
     */
    private function __construct(
        public readonly string $id,
        public readonly EventType $type,
        /** The original `type` string from the payload, even if unrecognized. */
        public readonly string $rawType,
        public readonly \DateTimeImmutable $created,
        public readonly array $data,
    ) {
    }

    /**
     * @param array<string, mixed> $raw
     */
    public static function fromArray(array $raw): self
    {
        $rawType = (string) ($raw['type'] ?? '');

        return new self(
            id: (string) ($raw['id'] ?? ''),
            type: EventType::tryFrom($rawType) ?? EventType::Unknown,
            rawType: $rawType,
            created: (new \DateTimeImmutable())->setTimestamp((int) ($raw['created'] ?? 0)),
            data: is_array($raw['data'] ?? null) ? $raw['data'] : [],
        );
    }
}
