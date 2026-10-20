<?php

declare(strict_types=1);

namespace Cortex\Shared\Api\Grid;

use Symfony\Component\HttpFoundation\JsonResponse;

final class GridCollectionResponse extends JsonResponse
{
    /**
     * @param array<string, mixed> $table
     * @param list<object> $collection
     */
    public function __construct(array $table, array $collection, GridQuery $query, int $total)
    {
        parent::__construct([
            'table' => $table,
            'collection' => $collection,
            'meta' => [
                'page' => $query->page,
                'perPage' => $query->perPage,
                'total' => $total,
                'cntPages' => (int) ceil($total / $query->perPage),
            ],
        ]);
    }
}
