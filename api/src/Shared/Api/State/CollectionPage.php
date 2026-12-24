<?php

declare(strict_types=1);

namespace Cortex\Shared\Api\State;

use Symfony\Component\HttpFoundation\Request;

final readonly class CollectionPage
{
    public function __construct(public int $page, public int $size)
    {
    }

    public static function fromRequest(mixed $request): self
    {
        if (!$request instanceof Request) {
            return new self(1, 30);
        }

        return new self(
            max(1, $request->query->getInt('page', 1)),
            min(100, max(1, $request->query->getInt('itemsPerPage', 30))),
        );
    }
}
