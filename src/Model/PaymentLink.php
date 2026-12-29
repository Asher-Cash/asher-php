<?php

declare(strict_types=1);

namespace Asher\Model;

use Asher\Util;

/**
 * A shareable checkout link. See {@see \Asher\Service\PaymentLinkService}.
 */
final class PaymentLink
{
    public function __construct(
        public readonly int $id,
        public readonly string $slug,
        public readonly string $title,
        public readonly ?float $amount,
        public readonly ?string $assetId,
        public readonly string $currency,
        public readonly bool $isActive,
        public readonly ?\DateTimeImmutable $expiresAt,
        public readonly ?float $minAmount,
        public readonly ?float $maxAmount,
        public readonly ?string $description,
        public readonly ?string $assetSymbol,
        public readonly ?string $redirectUrl,
        public readonly int $paymentCount,
        public readonly bool $isFixedAmount,
        public readonly bool $isSingleUse,
        public readonly bool $isRecurring,
        /** One of `"dashboard"` or `"api"`. */
        public readonly string $source,
        public readonly float $totalCollected,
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
            slug: (string) $data['slug'],
            title: (string) $data['title'],
            amount: Util::nullableFloat($data['amount'] ?? null),
            assetId: Util::nullableString($data['asset_id'] ?? null),
            currency: (string) $data['currency'],
            isActive: (bool) $data['is_active'],
            expiresAt: Util::parseDateTime($data['expires_at'] ?? null),
            minAmount: Util::nullableFloat($data['min_amount'] ?? null),
            maxAmount: Util::nullableFloat($data['max_amount'] ?? null),
            description: Util::nullableString($data['description'] ?? null),
            assetSymbol: Util::nullableString($data['asset_symbol'] ?? null),
            redirectUrl: Util::nullableString($data['redirect_url'] ?? null),
            paymentCount: (int) $data['payment_count'],
            isFixedAmount: (bool) $data['is_fixed_amount'],
            isSingleUse: (bool) $data['is_single_use'],
            isRecurring: (bool) $data['is_recurring'],
            source: (string) $data['source'],
            totalCollected: (float) $data['total_collected'],
            createdAt: Util::parseDateTime($data['created_at'] ?? null) ?? new \DateTimeImmutable('@0'),
            productId: Util::nullableInt($data['product_id'] ?? null),
            productName: Util::nullableString($data['product_name'] ?? null),
        );
    }
}
