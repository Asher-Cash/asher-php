<?php

declare(strict_types=1);

namespace Asher\Tests;

use Asher\Model\Transaction;
use PHPUnit\Framework\TestCase;

final class ModelTest extends TestCase
{
    private const BASE = [
        'id' => 1, 'status' => 'COMPLETED', 'amount' => 1, 'fee_amount' => 0.02,
        'fee_currency' => 'USDT', 'local_currency' => 'NGN', 'created_at' => '2026-12-29T00:00:00Z',
    ];

    public function testTransactionReadsFeesAndConversion(): void
    {
        $tx = Transaction::fromArray(self::BASE + [
            'received_amount' => 1.5, 'conversion_rate' => 1450, 'conversion_ngn' => 1450,
            'fees' => [
                'fee_bearer' => 'customer', 'base_amount' => 1000, 'platform_fee' => 15,
                'vat_amount' => 1.13, 'vat_percent' => 7.5, 'processing_fee' => 16.13,
                'total_charged' => 1016.13, 'merchant_settlement' => 1000,
            ],
        ]);

        self::assertSame(1.5, $tx->receivedAmount);
        self::assertSame(1450.0, $tx->conversionNgn);
        self::assertSame('customer', $tx->fees?->feeBearer);
        self::assertSame(1.13, $tx->fees?->vatAmount);
        self::assertSame(1000.0, $tx->fees?->merchantSettlement);
    }

    public function testOlderTransactionHasNoFees(): void
    {
        self::assertNull(Transaction::fromArray(self::BASE + ['fees' => null])->fees);
        self::assertNull(Transaction::fromArray(self::BASE)->fees);
    }
}
