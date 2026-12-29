<?php

declare(strict_types=1);

namespace Asher\Service;

use Asher\ListObject;
use Asher\Model\Invoice;
use Asher\Util;

/**
 * `$client->invoices` — invoices sent to customers for manual payment.
 *
 * Requires the `invoices:read` scope for {@see self::list()} and
 * `invoices:write` for {@see self::create()} / {@see self::update()} /
 * {@see self::send()}.
 */
final class InvoiceService extends AbstractService
{
    /**
     * `GET /v1/invoices`
     *
     * @param array<string, mixed> $params Optional: `page`, `limit`, `status`
     *     (exact-match filter).
     * @return ListObject<Invoice>
     */
    public function list(array $params = []): ListObject
    {
        $response = $this->http->requestJson('GET', '/v1/invoices', query: $params);

        $items = array_map(
            static fn (array $item): Invoice => Invoice::fromArray($item),
            $response['invoices'] ?? [],
        );

        return new ListObject($items, (int) ($response['total'] ?? 0));
    }

    /**
     * Auto-paginating variant of {@see self::list()}.
     *
     * @param array<string, mixed> $params
     * @return \Generator<int, Invoice>
     */
    public function listAutoPaging(array $params = []): \Generator
    {
        yield from $this->paginate($params, fn (array $p): ListObject => $this->list($p));
    }

    /**
     * `POST /v1/invoices` — idempotent.
     *
     * @param array<string, mixed> $params Fields: `notes`, `amount`
     *     (required), `due_date` (ISO date), `asset_id`, `customer_name`
     *     (required), `customer_email`, `currency` (optional; amounts are
     *     always in your account's currency, so if sent it must match it),
     *     `product_id` (which of your products to show at checkout; omit to
     *     use your default product).
     * @param string|null $idempotencyKey Overrides the auto-generated UUID v4.
     */
    public function create(array $params = [], ?string $idempotencyKey = null): Invoice
    {
        $response = $this->http->requestJson(
            'POST',
            '/v1/invoices',
            body: $params,
            idempotencyKey: $idempotencyKey ?? Util::uuid4(),
        );

        return Invoice::fromArray($response['invoice']);
    }

    /**
     * `PUT /v1/invoices/{id}` — same body shape as {@see self::create()}.
     *
     * Only invoices in `DRAFT` status can be edited; the API returns a 400
     * (`InvalidRequestException`) otherwise. The SDK doesn't special-case
     * this client-side — let the API's error surface.
     *
     * Omit `product_id` to keep the current product; 0 goes back to the default.
     *
     * @param array<string, mixed> $params
     */
    public function update(int $id, array $params = []): Invoice
    {
        $response = $this->http->requestJson('PUT', sprintf('/v1/invoices/%d', $id), body: $params);

        return Invoice::fromArray($response['invoice']);
    }

    /**
     * `POST /v1/invoices/{id}/send` — idempotent. No request body, no
     * resource payload in the response.
     *
     * @return array<string, mixed> Raw `{status, message}` response.
     */
    public function send(int $id, ?string $idempotencyKey = null): array
    {
        return $this->http->requestJson(
            'POST',
            sprintf('/v1/invoices/%d/send', $id),
            idempotencyKey: $idempotencyKey ?? Util::uuid4(),
        );
    }
}
