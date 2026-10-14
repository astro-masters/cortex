<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Application\Service;

use Cortex\Module\Catalog\Api\Dto\ProductUpdateRequest;
use Cortex\Module\Catalog\Application\Contract\CatalogProductResolutionInterface;
use Cortex\Module\Catalog\Application\Dto\CatalogProductResolution;
use Cortex\Module\Catalog\Domain\Enum\CatalogMatchStatus;
use Cortex\Module\Catalog\Infrastructure\Doctrine\MeasurementUnitAliasRepository;
use Cortex\Module\Catalog\Infrastructure\Doctrine\MeasurementUnitRepository;
use Cortex\Module\Catalog\Infrastructure\Doctrine\ProductRepository;
use Cortex\Module\Identity\Domain\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final readonly class CatalogProductResolver implements CatalogProductResolutionInterface
{
    public function __construct(
        private MeasurementUnitRepository $units,
        private MeasurementUnitAliasRepository $aliases,
        private ProductRepository $products,
        private ProductNameNormalizer $normalizer,
        private ProductManager $productManager,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function resolve(string $title, ?string $unitTitle, ?string $sourceMetricRate): CatalogProductResolution
    {
        $normalizedUnit = $unitTitle === null ? null : $this->normalizer->normalize($unitTitle);
        $unit = $normalizedUnit === null || $normalizedUnit === ''
            ? null
            : ($this->units->findActiveByNormalizedTitle($normalizedUnit)
                ?? $this->aliases->findByNormalizedAlias($normalizedUnit)?->getUnit());
        if ($unit === null || $unit->getDeletedAt() !== null) {
            return new CatalogProductResolution(CatalogMatchStatus::UnitUnknown, null, null, null, 'unit_unknown');
        }

        $product = $this->products->findByNormalizedTitle($this->normalizer->normalize($title));
        if ($product === null) {
            return new CatalogProductResolution(CatalogMatchStatus::New, $unit->getId(), null, null, null);
        }
        if ($product->getDeletedAt() !== null) {
            return new CatalogProductResolution(
                CatalogMatchStatus::Deleted,
                $unit->getId(),
                (string)$product->getId(),
                $product->getMetricRate(),
                'product_deleted'
            );
        }
        if ($product->getMetric() !== $unit) {
            return new CatalogProductResolution(
                CatalogMatchStatus::Conflict,
                $unit->getId(),
                (string)$product->getId(),
                $product->getMetricRate(),
                'product_unit_conflict'
            );
        }
        if ($sourceMetricRate !== null && is_numeric($sourceMetricRate) && is_numeric($product->getMetricRate())
            && bccomp($sourceMetricRate, $product->getMetricRate(), 6) !== 0) {
            return new CatalogProductResolution(
                CatalogMatchStatus::Conflict,
                $unit->getId(),
                (string)$product->getId(),
                $product->getMetricRate(),
                'metric_rate_conflict'
            );
        }

        return new CatalogProductResolution(CatalogMatchStatus::Matched, $unit->getId(), (string)$product->getId(), $product->getMetricRate(), null);
    }

    public function resolveMetricId(?string $unitTitle): ?string
    {
        $normalizedUnit = $unitTitle === null ? '' : $this->normalizer->normalize($unitTitle);
        if ($normalizedUnit === '') {
            return null;
        }
        $unit = $this->units->findActiveByNormalizedTitle($normalizedUnit)
            ?? $this->aliases->findByNormalizedAlias($normalizedUnit)?->getUnit();

        return $unit !== null && $unit->getDeletedAt() === null ? $unit->getId() : null;
    }

    public function updateMetricRate(string $productId, string $metricId, string $expectedRate, string $targetRate, User $actor): bool
    {
        return $this->entityManager->wrapInTransaction(function () use ($productId, $metricId, $expectedRate, $targetRate, $actor): bool {
            $product = $this->products->findActive($productId);
            if ($product === null) {
                return false;
            }
            $this->entityManager->lock($product, LockMode::PESSIMISTIC_WRITE);
            $catalogRate = $product->getMetricRate();
            if ((string)$product->getMetric()->getId() !== $metricId || !is_numeric($catalogRate) || !is_numeric($expectedRate)
                || bccomp($catalogRate, $expectedRate, 6) !== 0) {
                return false;
            }
            $this->productManager->update($product, new ProductUpdateRequest($product->getTitle(), $targetRate), $actor);

            return true;
        });
    }
}
