<?php

declare(strict_types=1);

namespace Asher\Tests;

use Asher\Event;
use Asher\EventType;
use Asher\Exception\SignatureVerificationException;
use Asher\Webhook;
use PHPUnit\Framework\TestCase;

final class WebhookTest extends TestCase
{
    private const SECRET = 'whsec_test_secret_12345';

    public function testConstructEventSucceedsWithAValidSignature(): void
    {
        $payload = json_encode([
            'id' => 'evt_abc123',
            'type' => 'payment.succeeded',
            'created' => time(),
            'data' => [
                'transaction_id' => 123,
                'status' => 'COMPLETED',
                'amount' => 25.0,
                'amount_usd' => 25.0,
                'local_amount' => null,
                'local_currency' => 'NGN',
                'asset_symbol' => 'USDC',
                'network' => 'SOL',
                'tx_hash' => '0xabc',
                'customer_email' => 'buyer@example.com',
                'payment_link_id' => 5,
                'invoice_id' => null,
                'invoice_number' => null,
                'created_at' => '2026-07-12T10:00:00Z',
            ],
        ], JSON_THROW_ON_ERROR);

        $header = $this->signPayload($payload, time());

        $event = Webhook::constructEvent($payload, $header, self::SECRET);

        self::assertInstanceOf(Event::class, $event);
        self::assertSame('evt_abc123', $event->id);
        self::assertSame(EventType::PaymentSucceeded, $event->type);
        self::assertSame(123, $event->data['transaction_id']);
        self::assertSame('COMPLETED', $event->data['status']);
    }

    public function testConstructEventParsesAPingEvent(): void
    {
        $payload = json_encode([
            'id' => 'evt_ping1',
            'type' => 'ping',
            'created' => time(),
            'data' => ['message' => 'This is a test event from Asher.'],
        ], JSON_THROW_ON_ERROR);

        $header = $this->signPayload($payload, time());

        $event = Webhook::constructEvent($payload, $header, self::SECRET);

        self::assertSame(EventType::Ping, $event->type);
        self::assertSame('This is a test event from Asher.', $event->data['message']);
    }

    public function testConstructEventThrowsOnSignatureMismatch(): void
    {
        $payload = '{"id":"evt_1","type":"ping","created":' . time() . ',"data":{"message":"hi"}}';
        $timestamp = time();
        $badSignature = str_repeat('0', 64);
        $header = "t={$timestamp},v1={$badSignature}";

        $this->expectException(SignatureVerificationException::class);
        $this->expectExceptionMessageMatches('/signature/i');

        Webhook::constructEvent($payload, $header, self::SECRET);
    }

    public function testConstructEventThrowsWhenPayloadIsTampered(): void
    {
        $originalPayload = '{"id":"evt_1","type":"ping","created":' . time() . ',"data":{"message":"hi"}}';
        $header = $this->signPayload($originalPayload, time());

        $tamperedPayload = '{"id":"evt_1","type":"ping","created":' . time() . ',"data":{"message":"tampered"}}';

        $this->expectException(SignatureVerificationException::class);

        Webhook::constructEvent($tamperedPayload, $header, self::SECRET);
    }

    public function testConstructEventThrowsOnExpiredTimestamp(): void
    {
        $payload = '{"id":"evt_1","type":"ping","created":100,"data":{"message":"hi"}}';
        $expiredTimestamp = time() - 1000;
        $header = $this->signPayload($payload, $expiredTimestamp);

        $this->expectException(SignatureVerificationException::class);
        $this->expectExceptionMessageMatches('/tolerance/i');

        Webhook::constructEvent($payload, $header, self::SECRET, 300);
    }

    public function testConstructEventThrowsOnMalformedHeader(): void
    {
        $this->expectException(SignatureVerificationException::class);
        $this->expectExceptionMessageMatches('/malformed/i');

        Webhook::constructEvent('{}', 'not-a-valid-header', self::SECRET);
    }

    public function testConstructEventThrowsOnNonNumericTimestamp(): void
    {
        $this->expectException(SignatureVerificationException::class);

        Webhook::constructEvent('{}', 't=not-a-number,v1=deadbeef', self::SECRET);
    }

    private function signPayload(string $payload, int $timestamp): string
    {
        $signature = hash_hmac('sha256', $timestamp . '.' . $payload, self::SECRET);

        return "t={$timestamp},v1={$signature}";
    }
}
