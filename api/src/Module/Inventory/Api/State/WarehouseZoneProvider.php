<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Inventory\Api\Resource\WarehouseZoneResource;
use Cortex\Module\Inventory\Domain\Entity\WarehouseZone;
use Cortex\Module\Inventory\Infrastructure\Doctrine\WarehouseZoneRepository;

/** @implements ProviderInterface<WarehouseZoneResource> */
final readonly class WarehouseZoneProvider implements ProviderInterface
{
    public function __construct(private WarehouseZoneRepository $zones)
    {
    }

    /** @return list<WarehouseZoneResource> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return array_map(
            static fn (WarehouseZone $zone): WarehouseZoneResource => new WarehouseZoneResource(
                (string)$zone->getId(),
                $zone->getCode(),
                $zone->getTitle(),
                $zone->getWarehouse()?->getId(),
            ),
            $this->zones->findAllOrdered(),
        );
    }
}
