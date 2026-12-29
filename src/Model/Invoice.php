<?php

declare(strict_types=1);

namespace Asher\Model;

use Asher\Util;

/**
 * An invoice sent to a customer for manual or asynchronous payment. See
 * {@see \Asher\Service\InvoiceService}.
 */
final class Invoice
{
    public function __construct(
        public readonly int $id,
        public readonly ?string $notes,
        public readonly float $amount,
        public readonly string $currency,
        /**
         * Open string enum: `DRAFT`, `SENT`, `PAID`, and possibly others added
         * server-side over time. Deliberately not a closed PHP enum — compare
         * against the raw string.
         */
        public readonly string $status,
        public readonly ?\DateTimeImmutable $dueDate,
        public readonly ?string $assetId,
        public readonly ?string $assetSymbol,
        public readonly ?string $network,
        public readonly ?string $depositAddress,
        public readonly string $customerName,
        public readonly string $invoiceNumber,
        public readonly ?string $customerEmail,
        public readonly string $businessName,
        public readonly \DateTimeImmutable $createdAt,
        /** The product shown at checkout. Null means your account's default product. */
        public readonly ?int $productId = null,
        public readonly ?string $productName = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],
            notes: Util::nullableString($data['notes'] ?? null),
            amount: (float) $data['amount'],
            currency: (string) $data['currency'],
            status: (string) $data['status'],
            dueDate: Util::parseDateTime($data['due_date'] ?? null),
            assetId: Util::nullableString($data['asset_id'] ?? null),
            assetSymbol: Util::nullableString($data['asset_symbol'] ?? null),
            network: Util::nullableString($data['network'] ?? null),
            depositAddress: Util::nullableString($data['deposit_address'] ?? null),
            customerName: (string) $data['customer_name'],
            invoiceNumber: (string) $data['invoice_number'],
            customerEmail: Util::nullableString($data['customer_email'] ?? null),
            businessName: (string) $data['business_name'],
            createdAt: Util::parseDateTime($data['created_at'] ?? null) ?? new \DateTimeImmutable('@0'),
            productId: Util::nullableInt($data['product_id'] ?? null),
            productName: Util::nullableString($data['product_name'] ?? null),
        );
    }
}
