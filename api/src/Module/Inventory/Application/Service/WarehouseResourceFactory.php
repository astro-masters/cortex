<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Application\Service;

use Cortex\Module\Inventory\Api\Resource\WarehouseResource;
use Cortex\Module\Inventory\Domain\Entity\Warehouse;

readonly class WarehouseResourceFactory
{
    public function create(Warehouse $warehouse): WarehouseResource
    {
        return new WarehouseResource(
            (string)$warehouse->getId(), $warehouse->getTitle(), $warehouse->getDescription(), $warehouse->getAddress(),
            $warehouse->getLatitude(), $warehouse->getLongitude(), $warehouse->getCreatedAt()->format(DATE_ATOM),
            $warehouse->getUpdatedAt()->format(DATE_ATOM), $warehouse->getUserCreated()->getId()->toRfc4122(),
            $warehouse->getUserUpdated()->getId()->toRfc4122(), $warehouse->getContract()?->getId()->toRfc4122(),
            $warehouse->getUserResponsible()?->getId()->toRfc4122(),
        );
    }
}
