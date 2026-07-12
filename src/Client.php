<?php

declare(strict_types=1);

namespace Asher;

use Asher\Service\CustomerService;
use Asher\Service\InvoiceService;
use Asher\Service\PaymentLinkService;
use Asher\Service\TransactionService;

/**
 * The entry point to the Asher SDK.
 *
 * ```php
 * $client = new \Asher\Client('sk_test_...');
 * $link = $client->paymentLinks->create(['title' => 'Order #1042', 'amount' => 25.0]);
 * ```
 *
 * Resources are exposed as public readonly properties: {@see self::$paymentLinks},
 * {@see self::$invoices}, {@see self::$transactions}, {@see self::$customers}.
 * Webhook verification is a separate static helper, {@see Webhook::constructEvent()},
 * that doesn't need a client instance.
 */
final class Client
{
    public const DEFAULT_BASE_URL = 'https://api.asher.cash';

    public const DEFAULT_MAX_RETRIES = 2;

    public const DEFAULT_TIMEOUT = 30;

    public readonly PaymentLinkService $paymentLinks;

    public readonly InvoiceService $invoices;

    public readonly TransactionService $transactions;

    public readonly CustomerService $customers;

    private readonly HttpClient $http;

    /**
     * @param string $apiKey Your Asher secret key (`sk_test_...` or
     *     `sk_live_...`). The key itself determines sandbox vs. live — there
     *     is no separate environment flag for the public API.
     * @param array{
     *     base_url?: string,
     *     max_retries?: int,
     *     timeout?: int,
     * } $options
     *     - `base_url`: override the API base URL (default
     *       `https://api.asher.cash`). Mainly useful for testing.
     *     - `max_retries`: max automatic retry attempts on network errors,
     *       429, and 500/502/503/504 (default 2, i.e. 3 attempts total).
     *     - `timeout`: per-request cURL timeout in seconds (default 30).
     */
    public function __construct(string $apiKey, array $options = [])
    {
        $baseUrl = $options['base_url'] ?? self::DEFAULT_BASE_URL;
        $maxRetries = $options['max_retries'] ?? self::DEFAULT_MAX_RETRIES;
        $timeout = $options['timeout'] ?? self::DEFAULT_TIMEOUT;

        $this->http = new HttpClient($apiKey, $baseUrl, $maxRetries, $timeout);

        $this->paymentLinks = new PaymentLinkService($this->http);
        $this->invoices = new InvoiceService($this->http);
        $this->transactions = new TransactionService($this->http);
        $this->customers = new CustomerService($this->http);
    }
}
