<?php

declare(strict_types=1);

namespace Cortex\Shared\Api\Response;

use Symfony\Component\HttpFoundation\JsonResponse;

final class PaginatedCollectionResponse extends JsonResponse
{
    /** @param list<object> $collection */
    public function __construct(array $collection, int $page, int $perPage, int $total)
    {
        parent::__construct([
            'collection' => $collection,
            'meta' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $total,
                'cntPages' => (int)ceil($total / $perPage),
            ],
        ]);
    }
}
