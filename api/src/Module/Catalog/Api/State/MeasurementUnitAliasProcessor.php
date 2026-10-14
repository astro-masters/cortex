<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Api\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Catalog\Api\Dto\MeasurementUnitAliasRequest;
use Cortex\Module\Catalog\Api\Resource\MeasurementUnitAliasResource;
use Cortex\Module\Catalog\Application\Exception\CatalogException;
use Cortex\Module\Catalog\Application\Service\CatalogResourceFactory;
use Cortex\Module\Catalog\Application\Service\MeasurementUnitManager;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Catalog\Infrastructure\Doctrine\MeasurementUnitAliasRepository;
use Cortex\Module\Catalog\Infrastructure\Doctrine\MeasurementUnitRepository;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object|null, MeasurementUnitAliasResource|null> */
final readonly class MeasurementUnitAliasProcessor implements ProcessorInterface
{
    public function __construct(
        private MeasurementUnitRepository $units,
        private MeasurementUnitAliasRepository $aliases,
        private MeasurementUnitManager $manager,
        private CatalogResourceFactory $resources
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ?MeasurementUnitAliasResource
    {
        $unitId = CatalogId::normalizeUriVariable($uriVariables['unitId'] ?? null);
        $unit = $unitId !== null ? $this->units->findActive($unitId) : null;
        if ($unit === null) {
            throw new CatalogException('Единица измерения не найдена.', Response::HTTP_NOT_FOUND, 'measurement_unit_not_found');
        }
        if ($operation instanceof Post) {
            if (!$data instanceof MeasurementUnitAliasRequest) {
                throw new \LogicException('Некорректные данные обозначения единицы.');
            }

            return $this->resources->alias($this->manager->addAlias($unit, $data));
        }
        $id = CatalogId::normalizeUriVariable($uriVariables['id'] ?? null);
        $alias = $id !== null ? $this->aliases->findForUnitById($unit, $id) : null;
        if ($alias === null) {
            throw new CatalogException(
                'Обозначение единицы не найдено: '.json_encode($uriVariables, JSON_THROW_ON_ERROR),
                Response::HTTP_NOT_FOUND,
                'unit_alias_not_found'
            );
        }
        if (!$operation instanceof Delete) {
            throw new \LogicException('Неизвестная операция с обозначением единицы.');
        }
        $this->manager->deleteAlias($alias);

        return null;
    }
}
