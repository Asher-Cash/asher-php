<?php

declare(strict_types=1);

namespace Asher;

/**
 * A single page of results from a `list()` call.
 *
 * `$data` holds the typed items for the current page (its element type
 * depends on which resource's `list()` returned it — e.g. `PaymentLink[]`
 * for `$client->paymentLinks->list()`). `$total` is the grand total of items
 * matching the query across *all* pages, as reported by the API.
 *
 * @template TItem
 * @implements \IteratorAggregate<int, TItem>
 */
final class ListObject implements \IteratorAggregate, \Countable
{
    /**
     * @param array<int, TItem> $data
     */
    public function __construct(
        public readonly array $data,
        public readonly int $total,
    ) {
    }

    /**
     * @return \ArrayIterator<int, TItem>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->data);
    }

    /**
     * Number of items on *this* page (see {@see self::$total} for the
     * grand total across all pages).
     */
    public function count(): int
    {
        return count($this->data);
    }
}
