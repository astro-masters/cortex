<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Catalog\Application\Exception\CatalogException;
use Cortex\Module\Catalog\Application\Service\CatalogResourceFactory;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Catalog\Infrastructure\Doctrine\MeasurementUnitAliasRepository;
use Cortex\Module\Catalog\Infrastructure\Doctrine\MeasurementUnitRepository;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProviderInterface<object> */
final readonly class MeasurementUnitAliasProvider implements ProviderInterface
{
    public function __construct(
        private MeasurementUnitRepository $units,
        private MeasurementUnitAliasRepository $aliases,
        private CatalogResourceFactory $resources
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array
    {
        $id = CatalogId::normalizeUriVariable($uriVariables['unitId'] ?? null);
        $unit = $id !== null ? $this->units->findActive($id) : null;
        if ($unit === null) {
            throw new CatalogException('Единица измерения не найдена.', Response::HTTP_NOT_FOUND, 'measurement_unit_not_found');
        }

        return array_map($this->resources->alias(...), $this->aliases->findForUnit($unit));
    }
}
