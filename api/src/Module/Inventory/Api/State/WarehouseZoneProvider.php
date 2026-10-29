<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Inventory\Api\Resource\WarehouseZoneResource;
use Cortex\Module\Inventory\Domain\Entity\WarehouseZone;
use Doctrine\ORM\EntityManagerInterface;

/** @implements ProviderInterface<WarehouseZoneResource> */
final readonly class WarehouseZoneProvider implements ProviderInterface
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /** @return list<WarehouseZoneResource> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        return array_map(static fn (WarehouseZone $zone): WarehouseZoneResource => new WarehouseZoneResource((string) $zone->getId(), $zone->getCode(), $zone->getTitle(), $zone->getWarehouse()?->getId()), $this->em->getRepository(WarehouseZone::class)->findBy([], ['title' => 'ASC', 'id' => 'ASC']));
    }
}
