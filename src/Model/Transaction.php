<?php

declare(strict_types=1);

namespace Asher\Model;

use Asher\Util;

/**
 * A completed (or in-flight) payment. Read-only — transactions are produced
 * by the platform, never created via the API. See
 * {@see \Asher\Service\TransactionService}.
 */
final class Transaction
{
    public function __construct(
        public readonly int $id,
        public readonly string $status,
        public readonly ?string $txHash,
        public readonly float $amount,
        public readonly ?string $assetId,
        public readonly ?string $network,
        public readonly ?int $invoiceId,
        public readonly ?float $amountUsd,
        public readonly float $feeAmount,
        public readonly ?int $customerId,
        /**
         * Amount in `$localCurrency`. Null when no local value was recorded.
         */
        public readonly ?float $localAmount,
        public readonly string $feeCurrency,
        public readonly ?string $assetSymbol,
        public readonly ?string $assetNetwork,
        public readonly ?string $customerEmail,
        public readonly ?int $paymentLinkId,
        public readonly string $localCurrency,
        public readonly ?string $senderAddress,
        public readonly ?string $receiverAddress,
        public readonly \DateTimeImmutable $createdAt,
        /** What actually arrived, in the crypto asset. Can differ from `$amount`. */
        public readonly ?float $receivedAmount = null,
        /** Naira per coin when converted: the quoted rate until sold, then the sale rate. Null if kept in crypto. */
        public readonly ?float $conversionRate = null,
        /** Naira value the payment was converted to. */
        public readonly ?float $conversionNgn = null,
        /** Fee and VAT breakdown. Null on older payments. */
        public readonly ?FeeBreakdown $fees = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],
            status: (string) $data['status'],
            txHash: Util::nullableString($data['tx_hash'] ?? null),
            amount: (float) $data['amount'],
            assetId: Util::nullableString($data['asset_id'] ?? null),
            network: Util::nullableString($data['network'] ?? null),
            invoiceId: Util::nullableInt($data['invoice_id'] ?? null),
            amountUsd: Util::nullableFloat($data['amount_usd'] ?? null),
            feeAmount: (float) $data['fee_amount'],
            customerId: Util::nullableInt($data['customer_id'] ?? null),
            localAmount: Util::nullableFloat($data['local_amount'] ?? null),
            feeCurrency: (string) $data['fee_currency'],
            assetSymbol: Util::nullableString($data['asset_symbol'] ?? null),
            assetNetwork: Util::nullableString($data['asset_network'] ?? null),
            customerEmail: Util::nullableString($data['customer_email'] ?? null),
            paymentLinkId: Util::nullableInt($data['payment_link_id'] ?? null),
            localCurrency: (string) $data['local_currency'],
            senderAddress: Util::nullableString($data['sender_address'] ?? null),
            receiverAddress: Util::nullableString($data['receiver_address'] ?? null),
            createdAt: Util::parseDateTime($data['created_at'] ?? null) ?? new \DateTimeImmutable('@0'),
            receivedAmount: Util::nullableFloat($data['received_amount'] ?? null),
            conversionRate: Util::nullableFloat($data['conversion_rate'] ?? null),
            conversionNgn: Util::nullableFloat($data['conversion_ngn'] ?? null),
            fees: is_array($data['fees'] ?? null) ? FeeBreakdown::fromArray($data['fees']) : null,
        );
    }
}
