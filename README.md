# Asher PHP SDK

The official PHP library for the [Asher](https://asher.cash) API — accept stablecoin
payments from customers and settle to local currency.

Requires **PHP 8.1+**. Talks to the API over `ext-curl` directly — no Guzzle, no
heavyweight dependencies.

## Installation

Add the GitHub repository to your `composer.json`:

```json
{
    "repositories": [
        { "type": "vcs", "url": "https://github.com/Asher-Cash/asher-php" }
    ]
}
```

Then install it:

```bash
composer require asher/asher-php:dev-main
```

## Quickstart

```php
require 'vendor/autoload.php';

$client = new \Asher\Client('sk_test_...');

$link = $client->paymentLinks->create([
    'title' => 'Order #1042',
    'amount' => 25.00,
    'currency' => 'USD',
]);

echo $link->slug;   // e.g. "order-1042-9f3a"
echo $link->id;     // e.g. 481
```

Every secret key (`sk_test_...` for sandbox, `sk_live_...` for live) determines its
own environment — there's no separate environment flag to set.

## The client

```php
$client = new \Asher\Client('sk_test_...', [
    'base_url'    => 'https://api.asher.cash', // default; override for testing
    'max_retries' => 2,                        // default; 3 attempts total
    'timeout'     => 30,                       // default; per-request seconds
]);
```

Resources are exposed as public properties on the client:

| Property               | Resource                                    |
|-------------------------|----------------------------------------------|
| `$client->paymentLinks` | `Asher\Service\PaymentLinkService`            |
| `$client->invoices`     | `Asher\Service\InvoiceService`                |
| `$client->transactions` | `Asher\Service\TransactionService`            |
| `$client->customers`    | `Asher\Service\CustomerService`               |

Webhook verification (`Asher\Webhook::constructEvent()`) is a static helper and does
not require a `Client` instance — see [Verifying webhooks](#verifying-webhooks) below.

## Method reference

All `list()` methods accept an associative array of query params and return an
`Asher\ListObject` with `->data` (array of typed items for that page) and `->total`
(int — the grand total across *all* pages, not just the current one).

Every resource also has a `listAutoPaging()` generator that transparently walks every
page for you:

```php
foreach ($client->paymentLinks->listAutoPaging(['limit' => 100]) as $link) {
    echo $link->title . "\n";
}
```

| Method | HTTP | Scope required | Notes |
|---|---|---|---|
| `paymentLinks->list(array $params = [])` | `GET /v1/payment-links` | `payment_links:read` | params: `page`, `limit` |
| `paymentLinks->listAutoPaging(array $params = [])` | — | `payment_links:read` | `Generator<PaymentLink>` |
| `paymentLinks->create(array $params, ?string $idempotencyKey = null)` | `POST /v1/payment-links` | `payment_links:write` | idempotent |
| `paymentLinks->update(int $id, array $params)` | `PUT /v1/payment-links/{id}` | `payment_links:write` | replaces the record: fields left out are cleared |
| `paymentLinks->deactivate(int $id)` | `PUT /v1/payment-links/{id}/deactivate` | `payment_links:write` | returns raw `{status, message}` array |
| `invoices->list(array $params = [])` | `GET /v1/invoices` | `invoices:read` | params: `page`, `limit`, `status` |
| `invoices->listAutoPaging(array $params = [])` | — | `invoices:read` | `Generator<Invoice>` |
| `invoices->create(array $params, ?string $idempotencyKey = null)` | `POST /v1/invoices` | `invoices:write` | idempotent |
| `invoices->update(int $id, array $params)` | `PUT /v1/invoices/{id}` | `invoices:write` | only `DRAFT` invoices are editable — the API 400s otherwise |
| `invoices->send(int $id, ?string $idempotencyKey = null)` | `POST /v1/invoices/{id}/send` | `invoices:write` | idempotent, returns raw `{status, message}` array |
| `transactions->list(array $params = [])` | `GET /v1/transactions` | `transactions:read` | params: `page`, `limit`, `status`, `search`, `date_from`, `date_to` |
| `transactions->listAutoPaging(array $params = [])` | — | `transactions:read` | `Generator<Transaction>` |
| `transactions->export(array $params = [])` | `GET /v1/transactions/export` | `transactions:read` | returns raw CSV bytes as a `string`, not JSON |
| `customers->list(array $params = [])` | `GET /v1/customers` | `customers:read` | params: `page`, `limit`, `search` |
| `customers->listAutoPaging(array $params = [])` | — | `customers:read` | `Generator<Customer>` |
| `customers->create(array $params, ?string $idempotencyKey = null)` | `POST /v1/customers` | `customers:write` | idempotent |
| `customers->update(int $id, array $params)` | `PUT /v1/customers/{id}` | `customers:write` | replaces the record: fields left out are cleared |

`paymentLinks->update()` and `customers->update()` replace the record: any field you leave out is
cleared, so pass the current value of everything you want to keep. The one exception
is a payment link's `product_id`, which stays as it is when you leave it out (`0` goes
back to your default product). A link's amount, asset and currency can't be changed
after it is created.

```php
$client->customers->update($customer->id, [
    'email' => $customer->email,
    'name'  => $customer->name,
    'phone' => '+2348012345678',
    'notes' => $customer->notes,
]);
```

### Examples

```php
// List, one page at a time
$page = $client->invoices->list(['page' => 1, 'limit' => 50, 'status' => 'SENT']);
echo $page->total;       // grand total matching the filter
foreach ($page->data as $invoice) {
    echo $invoice->invoiceNumber . "\n";
}

// Auto-pagination
foreach ($client->transactions->listAutoPaging(['status' => 'COMPLETED']) as $tx) {
    echo $tx->id . ': ' . $tx->amount . ' ' . $tx->assetSymbol . "\n";
}

// Create an invoice
$invoice = $client->invoices->create([
    'customer_name' => 'Jane Doe',
    'customer_email' => 'jane@example.com',
    'amount' => 150.00,
    'notes' => 'Consulting — July',
]);
$client->invoices->send($invoice->id);

// Export transactions as CSV
$csv = $client->transactions->export(['date_from' => '2026-07-01', 'date_to' => '2026-07-31']);
file_put_contents('transactions.csv', $csv);

// Create a customer
$customer = $client->customers->create([
    'name' => 'Jane Doe',
    'email' => 'jane@example.com',
]);
```

## Idempotency

Every mutating (`POST`) method — `paymentLinks->create()`, `invoices->create()`,
`invoices->send()`, `customers->create()` — automatically generates a UUID v4 and
sends it as the `Idempotency-Key` header if you don't supply one. The API caches the
first response for a given key for 24h (per API key) and replays it verbatim on
retry, including cached errors — this is what makes it safe for the SDK to
auto-retry POSTs on network failure or 429/5xx.

To supply your own key (e.g. one derived from your own order ID, so retries across
separate SDK calls also dedupe):

```php
$link = $client->paymentLinks->create(
    ['title' => 'Order #1042', 'amount' => 25.00],
    idempotencyKey: 'order-1042-payment-link',
);
```

## Retries

The SDK automatically retries:

- network/connection-level failures (DNS, timeout, connection refused, etc.)
- `429` (rate limited)
- `500`, `502`, `503`, `504`

It does **not** retry other 4xx responses (400, 401, 403, 404, 422) — those indicate
a request that won't succeed on retry without changes.

Backoff is exponential with jitter: starting around 0.5s, doubling each attempt, capped
around 8s. `max_retries` (default `2`, so 3 attempts total) is configurable on the
client. On a `429`, the SDK prefers the server's `retry_after` value (from the
response body) over its own computed backoff, when present.

```php
$client = new \Asher\Client('sk_test_...', ['max_retries' => 5]);
```

## Errors

All SDK exceptions extend `Asher\Exception\AsherException` (itself a `\Exception`),
which exposes:

- `getMessage()` / `getAsherMessage()` — the server's error message (both return the
  same string; `getAsherMessage()` exists purely for readability at call sites)
- `getStatusCode(): ?int` — the HTTP status code, or `null` for connection failures
- `getBody(): array` — the raw decoded JSON response body, or `[]` if none

| Exception | HTTP status | Meaning |
|---|---|---|
| `Asher\Exception\AuthenticationException` | 401 | missing/invalid/inactive API key |
| `Asher\Exception\PermissionException` | 403 | key lacks the required scope |
| `Asher\Exception\NotFoundException` | 404 | resource doesn't exist |
| `Asher\Exception\InvalidRequestException` | 400 / 422 | validation failure (server messages are generic, not field-level) |
| `Asher\Exception\RateLimitException` | 429 | rate limited after retries exhausted; has `getRetryAfter(): ?float` |
| `Asher\Exception\ApiException` | any other non-2xx | catch-all |
| `Asher\Exception\ConnectionException` | — | no response received, after retries exhausted |

```php
use Asher\Exception\AsherException;
use Asher\Exception\InvalidRequestException;
use Asher\Exception\RateLimitException;

try {
    $client->paymentLinks->create(['title' => 'Order #1042']);
} catch (RateLimitException $e) {
    sleep((int) ($e->getRetryAfter() ?? 5));
} catch (InvalidRequestException $e) {
    log_error('Bad request: ' . $e->getAsherMessage());
} catch (AsherException $e) {
    log_error(sprintf('Asher API error [%s]: %s', $e->getStatusCode(), $e->getAsherMessage()));
}
```

## Verifying webhooks

Asher signs webhook request bodies with an `Asher-Signature` header shaped like
`t=1699999999,v1=<hex hmac>`. Verify it with `Asher\Webhook::constructEvent()` using
your webhook signing secret from the dashboard:

```php
$payload = file_get_contents('php://input');
$sigHeader = $_SERVER['HTTP_ASHER_SIGNATURE'] ?? '';
$secret = getenv('ASHER_WEBHOOK_SECRET');

try {
    $event = \Asher\Webhook::constructEvent($payload, $sigHeader, $secret);
} catch (\Asher\Exception\SignatureVerificationException $e) {
    http_response_code(400);
    exit;
}

switch ($event->type) {
    case \Asher\EventType::PaymentSucceeded:
        // $event->data['transaction_id'], $event->data['amount'], etc.
        break;
    case \Asher\EventType::InvoicePaid:
        break;
    case \Asher\EventType::Ping:
        // test delivery from the dashboard — just acknowledge it
        break;
}

http_response_code(200);
```

`constructEvent()` throws `Asher\Exception\SignatureVerificationException` if the
header is malformed, the signature doesn't match, or the timestamp is outside the
tolerance window (default 300s / 5 minutes, overridable via the 4th argument) — the
exception message tells you which check failed.

**Important — raw body only.** The signature is computed over the *exact* raw request
bytes. Never pass a re-encoded/re-serialized version of the JSON (e.g. `json_encode`
after `json_decode`) — re-serialization can reorder keys or change formatting and
will break verification.

### Laravel

Laravel's global middleware parses the request body before your controller runs,
so `$request->input(...)` is not the raw body by the time you see it. Read the raw
body explicitly instead:

```php
use Illuminate\Http\Request;

Route::post('/webhooks/asher', function (Request $request) {
    $payload = $request->getContent(); // raw body, unaffected by JSON-parsing middleware
    $sigHeader = $request->header('Asher-Signature', '');

    try {
        $event = \Asher\Webhook::constructEvent($payload, $sigHeader, config('services.asher.webhook_secret'));
    } catch (\Asher\Exception\SignatureVerificationException $e) {
        return response()->json(['error' => 'invalid signature'], 400);
    }

    // handle $event...

    return response()->noContent();
});
```

If you've added the route to the `web` middleware group, also consider excluding it
from CSRF verification (`VerifyCsrfToken::$except`) since inbound webhooks won't carry
a Laravel CSRF token.

## Types

Every resource is a `readonly` class with typed, nullable-where-appropriate
properties. Datetime fields are parsed into `\DateTimeImmutable`.

- `Asher\Model\PaymentLink`
- `Asher\Model\Invoice`
- `Asher\Model\Transaction`
- `Asher\Model\Customer`
- `Asher\Event` / `Asher\EventType` (webhooks)

## Development

```bash
composer install
composer lint   # php -l on every source file
composer test   # PHPUnit
```

## License

MIT
