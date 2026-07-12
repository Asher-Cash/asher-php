<?php

declare(strict_types=1);

namespace Asher\Service;

use Asher\ListObject;
use Asher\Model\Transaction;

/**
 * `$client->transactions` — completed (or in-flight) payments. Read-only:
 * transactions are produced by the platform, never created via the API.
 *
 * Requires the `transactions:read` scope.
 */
final class TransactionService extends AbstractService
{
    /**
     * `GET /v1/transactions`
     *
     * @param array<string, mixed> $params Optional: `page`, `limit`,
     *     `status`, `search` (free text), `date_from`, `date_to` (ISO dates).
     * @return ListObject<Transaction>
     */
    public function list(array $params = []): ListObject
    {
        $response = $this->http->requestJson('GET', '/v1/transactions', query: $params);

        $items = array_map(
            static fn (array $item): Transaction => Transaction::fromArray($item),
            $response['transactions'] ?? [],
        );

        return new ListObject($items, (int) ($response['total'] ?? 0));
    }

    /**
     * Auto-paginating variant of {@see self::list()}.
     *
     * @param array<string, mixed> $params
     * @return \Generator<int, Transaction>
     */
    public function listAutoPaging(array $params = []): \Generator
    {
        yield from $this->paginate($params, fn (array $p): ListObject => $this->list($p));
    }

    /**
     * `GET /v1/transactions/export` — same filters as {@see self::list()},
     * but unpaginated (exports everything matching) and returns a raw CSV
     * file rather than the standard JSON envelope.
     *
     * @param array<string, mixed> $params Optional: `status`, `search`,
     *     `date_from`, `date_to`.
     * @return string Raw CSV bytes — write to a file, parse, stream to the
     *     browser, etc. as needed.
     */
    public function export(array $params = []): string
    {
        return $this->http->requestRaw('GET', '/v1/transactions/export', $params);
    }
}
