<?php

declare(strict_types=1);

namespace Asher;

/**
 * The `type` field of a webhook {@see Event}.
 */
enum EventType: string
{
    case PaymentSucceeded = 'payment.succeeded';
    case PaymentFailed = 'payment.failed';
    case InvoicePaid = 'invoice.paid';
    case Ping = 'ping';

    /**
     * A forward-compatibility fallback for event types the SDK doesn't know
     * about yet. Check {@see Event::$rawType} for the original string.
     */
    case Unknown = 'unknown';
}
