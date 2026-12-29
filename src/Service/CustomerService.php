<?php

declare(strict_types=1);

namespace Asher\Service;

use Asher\ListObject;
use Asher\Model\Customer;
use Asher\Util;

/**
 * `$client->customers` — end customers who have paid or been billed through
 * Asher.
 *
 * Requires the `customers:read` scope for {@see self::list()} and
 * `customers:write` for {@see self::create()} / {@see self::update()}.
 */
final class CustomerService extends AbstractService
{
    /**
     * `GET /v1/customers`
     *
     * @param array<string, mixed> $params Optional: `page`, `limit`,
     *     `search` (matches name/email/phone).
     * @return ListObject<Customer>
     */
    public function list(array $params = []): ListObject
    {
        $response = $this->http->requestJson('GET', '/v1/customers', query: $params);

        $items = array_map(
            static fn (array $item): Customer => Customer::fromArray($item),
            $response['customers'] ?? [],
        );

        return new ListObject($items, (int) ($response['total'] ?? 0));
    }

    /**
     * Auto-paginating variant of {@see self::list()}.
     *
     * @param array<string, mixed> $params
     * @return \Generator<int, Customer>
     */
    public function listAutoPaging(array $params = []): \Generator
    {
        yield from $this->paginate($params, fn (array $p): ListObject => $this->list($p));
    }

    /**
     * `POST /v1/customers` — idempotent.
     *
     * @param array<string, mixed> $params Fields: `name`, `email`
     *     (required), `phone`, `notes`.
     * @param string|null $idempotencyKey Overrides the auto-generated UUID v4.
     */
    public function create(array $params = [], ?string $idempotencyKey = null): Customer
    {
        $response = $this->http->requestJson(
            'POST',
            '/v1/customers',
            body: $params,
            idempotencyKey: $idempotencyKey ?? Util::uuid4(),
        );

        return Customer::fromArray($response['customer']);
    }

    /**
     * `PUT /v1/customers/{id}` — replaces a customer's details.
     *
     * Any field you leave out is cleared, so pass the current value of
     * everything you want to keep.
     *
     * @param int $id
     * @param array<string, mixed> $params Fields: `email` (required), `name`, `phone`, `notes`.
     */
    public function update(int $id, array $params): Customer
    {
        $response = $this->http->requestJson('PUT', sprintf('/v1/customers/%d', $id), body: $params);

        return Customer::fromArray($response['customer']);
    }
}
