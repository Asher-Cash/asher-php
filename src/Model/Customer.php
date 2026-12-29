<?php

declare(strict_types=1);

namespace Asher\Model;

use Asher\Util;

/**
 * An end customer who has paid (or been billed) through Asher. See
 * {@see \Asher\Service\CustomerService}.
 */
final class Customer
{
    public function __construct(
        public readonly int $id,
        public readonly string $email,
        public readonly ?string $name,
        public readonly ?string $phone,
        public readonly ?string $notes,
        public readonly float $totalSpent,
        public readonly int $transactionCount,
        public readonly ?\DateTimeImmutable $lastTransactionAt,
        public readonly \DateTimeImmutable $createdAt,
        /** Total in your account's currency. Null when no payment has a local value. */
        public readonly ?float $totalSpentLocal = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],
            email: (string) $data['email'],
            name: Util::nullableString($data['name'] ?? null),
            phone: Util::nullableString($data['phone'] ?? null),
            notes: Util::nullableString($data['notes'] ?? null),
            totalSpent: (float) $data['total_spent'],
            transactionCount: (int) $data['transaction_count'],
            lastTransactionAt: Util::parseDateTime($data['last_transaction_at'] ?? null),
            createdAt: Util::parseDateTime($data['created_at'] ?? null) ?? new \DateTimeImmutable('@0'),
            totalSpentLocal: Util::nullableFloat($data['total_spent_local'] ?? null),
        );
    }
}
