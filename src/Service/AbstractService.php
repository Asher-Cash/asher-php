<?php

declare(strict_types=1);

namespace Asher\Service;

use Asher\HttpClient;
use Asher\ListObject;

/**
 * Shared plumbing for per-resource service classes.
 */
abstract class AbstractService
{
    public function __construct(protected readonly HttpClient $http)
    {
    }

    /**
     * Walk every page of a list endpoint, yielding individual items, by
     * incrementing `page` until an empty page comes back.
     *
     * @param array<string, mixed> $params
     * @param callable(array<string, mixed>): ListObject $fetchPage
     * @return \Generator<int, mixed>
     */
    protected function paginate(array $params, callable $fetchPage): \Generator
    {
        $page = (int) ($params['page'] ?? 1);

        while (true) {
            $params['page'] = $page;

            /** @var ListObject $listObject */
            $listObject = $fetchPage($params);

            if (count($listObject->data) === 0) {
                return;
            }

            yield from $listObject->data;

            $page++;
        }
    }
}
