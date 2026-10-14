<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Application\Service;

use Cortex\Module\Catalog\Api\Dto\MeasurementUnitAliasRequest;
use Cortex\Module\Catalog\Api\Dto\MeasurementUnitRequest;
use Cortex\Module\Catalog\Application\Contract\CatalogMeasurementUnitUsageCheckerInterface;
use Cortex\Module\Catalog\Application\Exception\CatalogException;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnitAlias;
use Cortex\Module\Catalog\Infrastructure\Doctrine\ProductRepository;
use Cortex\Module\Identity\Domain\Entity\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\Response;

final readonly class MeasurementUnitManager
{
    /** @param iterable<CatalogMeasurementUnitUsageCheckerInterface> $usageCheckers */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ProductRepository $products,
        #[AutowireIterator('catalog.measurement_unit_usage_checker')]
        private iterable $usageCheckers,
    ) {
    }

    public function create(MeasurementUnitRequest $data, User $actor): MeasurementUnit
    {
        $unit = new MeasurementUnit(trim($data->code), trim($data->title), $actor);
        $this->entityManager->persist($unit);
        $this->flushUnique('Код единицы уже используется.', 'unit_duplicate');

        return $unit;
    }

    private function flushUnique(string $message, string $type): void
    {
        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException $exception) {
            throw new CatalogException($message, Response::HTTP_CONFLICT, $type, $exception);
        }
    }

    public function update(MeasurementUnit $unit, MeasurementUnitRequest $data, User $actor): MeasurementUnit
    {
        if ($unit->getCode() !== trim($data->code)) {
            throw new CatalogException('Внутренний код единицы после создания изменить нельзя.', Response::HTTP_UNPROCESSABLE_ENTITY, 'unit_code_immutable');
        }
        $unit->update(trim($data->title), $actor);
        $this->entityManager->flush();

        return $unit;
    }

    public function delete(MeasurementUnit $unit, User $actor): void
    {
        $this->entityManager->wrapInTransaction(function () use ($unit, $actor): void {
            $this->entityManager->lock($unit, LockMode::PESSIMISTIC_WRITE);
            $this->entityManager->refresh($unit);
            foreach ($this->usageCheckers as $checker) {
                if ($checker->isUsed($unit)) {
                    throw new CatalogException(
                        'Единица используется товарами, работами или документами и не может быть удалена.',
                        Response::HTTP_CONFLICT,
                        'unit_in_use'
                    );
                }
            }
            if ($this->products->isUsedByUnit($unit)) {
                throw new CatalogException('Единица используется товарами и не может быть удалена.', Response::HTTP_CONFLICT, 'unit_in_use');
            }
            $unit->delete($actor);
            $this->entityManager->flush();
        });
    }

    public function addAlias(MeasurementUnit $unit, MeasurementUnitAliasRequest $data): MeasurementUnitAlias
    {
        $value = preg_replace('/[\p{Z}\s]+/u', ' ', trim($data->alias)) ?? trim($data->alias);
        $alias = mb_strtolower(trim($value), 'UTF-8');
        $entity = new MeasurementUnitAlias($unit, $alias);
        $this->entityManager->persist($entity);
        $this->flushUnique('Такое обозначение уже зарегистрировано.', 'unit_alias_duplicate');

        return $entity;
    }

    public function deleteAlias(MeasurementUnitAlias $alias): void
    {
        $this->entityManager->remove($alias);
        $this->entityManager->flush();
    }
}
