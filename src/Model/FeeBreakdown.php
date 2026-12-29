<?php

declare(strict_types=1);

namespace Asher\Model;

/**
 * How the fee on a payment was worked out, in the payment's local currency.
 */
final class FeeBreakdown
{
    public function __construct(
        /** Who paid the fee: `merchant` (you) or `customer`. */
        public readonly string $feeBearer,
        public readonly float $baseAmount,
        public readonly float $platformFee,
        /** VAT, charged on the platform fee only. */
        public readonly float $vatAmount,
        public readonly float $vatPercent,
        /** What the customer paid on top of `$baseAmount`, VAT included, when they bore the fee. */
        public readonly float $processingFee,
        public readonly float $totalCharged,
        /** What you receive after fees. */
        public readonly float $merchantSettlement,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            feeBearer: (string) ($data['fee_bearer'] ?? ''),
            baseAmount: (float) ($data['base_amount'] ?? 0),
            platformFee: (float) ($data['platform_fee'] ?? 0),
            vatAmount: (float) ($data['vat_amount'] ?? 0),
            vatPercent: (float) ($data['vat_percent'] ?? 0),
            processingFee: (float) ($data['processing_fee'] ?? 0),
            totalCharged: (float) ($data['total_charged'] ?? 0),
            merchantSettlement: (float) ($data['merchant_settlement'] ?? 0),
        );
    }
}
