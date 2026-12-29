<?php

declare(strict_types=1);

namespace Asher\Service;

use Asher\ListObject;
use Asher\Model\PaymentLink;
use Asher\Util;

/**
 * `$client->paymentLinks` — shareable checkout links.
 *
 * Requires the `payment_links:read` scope for {@see self::list()} and
 * `payment_links:write` for {@see self::create()} / {@see self::update()} / {@see self::deactivate()}.
 */
final class PaymentLinkService extends AbstractService
{
    /**
     * `GET /v1/payment-links`
     *
     * @param array<string, mixed> $params Optional: `page`, `limit`.
     * @return ListObject<PaymentLink>
     */
    public function list(array $params = []): ListObject
    {
        $response = $this->http->requestJson('GET', '/v1/payment-links', query: $params);

        $items = array_map(
            static fn (array $item): PaymentLink => PaymentLink::fromArray($item),
            $response['payment_links'] ?? [],
        );

        return new ListObject($items, (int) ($response['total'] ?? 0));
    }

    /**
     * Auto-paginating variant of {@see self::list()} — transparently walks
     * every page, yielding one {@see PaymentLink} at a time.
     *
     * @param array<string, mixed> $params
     * @return \Generator<int, PaymentLink>
     */
    public function listAutoPaging(array $params = []): \Generator
    {
        yield from $this->paginate($params, fn (array $p): ListObject => $this->list($p));
    }

    /**
     * `POST /v1/payment-links` — idempotent.
     *
     * @param array<string, mixed> $params Fields: `title` (required),
     *     `amount` (nullable float — omit for merchant-sets-amount-at-checkout),
     *     `asset_id`, `currency`, `expires_at` (ISO datetime), `min_amount`,
     *     `max_amount`, `description`, `redirect_url`, `is_fixed_amount`,
     *     `is_single_use`, `is_recurring`, `product_id` (which of your
     *     products to show at checkout; omit to use your default product).
     * @param string|null $idempotencyKey Overrides the auto-generated UUID v4.
     */
    public function create(array $params = [], ?string $idempotencyKey = null): PaymentLink
    {
        $response = $this->http->requestJson(
            'POST',
            '/v1/payment-links',
            body: $params,
            idempotencyKey: $idempotencyKey ?? Util::uuid4(),
        );

        return PaymentLink::fromArray($response['payment_link']);
    }

    /**
     * `PUT /v1/payment-links/{id}` — replaces a payment link's details.
     *
     * Any field you leave out is cleared (leaving out `expires_at` removes the
     * expiry), so pass the current value of everything you want to keep. The
     * one exception is `product_id`: left out, the link keeps its product; `0`
     * goes back to your default product. The amount, asset and currency can't
     * be changed.
     *
     * @param int $id
     * @param array<string, mixed> $params Fields: `title` (required), `expires_at`, `min_amount`,
     *     `max_amount`, `description`, `redirect_url`, `product_id`.
     */
    public function update(int $id, array $params): PaymentLink
    {
        $response = $this->http->requestJson('PUT', sprintf('/v1/payment-links/%d', $id), body: $params);

        return PaymentLink::fromArray($response['payment_link']);
    }

    /**
     * `PUT /v1/payment-links/{id}/deactivate` — no request body, no resource
     * payload in the response.
     *
     * @return array<string, mixed> Raw `{status, message}` response.
     */
    public function deactivate(int $id): array
    {
        return $this->http->requestJson('PUT', sprintf('/v1/payment-links/%d/deactivate', $id));
    }
}
