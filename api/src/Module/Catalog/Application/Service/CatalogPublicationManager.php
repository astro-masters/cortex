<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Application\Service;

use Cortex\Module\Catalog\Application\Contract\CatalogPublicationInterface;
use Cortex\Module\Catalog\Application\Exception\CatalogException;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Catalog\Domain\Entity\Product;
use Cortex\Module\Catalog\Infrastructure\Doctrine\MeasurementUnitAliasRepository;
use Cortex\Module\Catalog\Infrastructure\Doctrine\MeasurementUnitRepository;
use Cortex\Module\Catalog\Infrastructure\Doctrine\ProductRepository;
use Cortex\Module\Identity\Domain\Entity\User;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

final readonly class CatalogPublicationManager implements CatalogPublicationInterface
{
    public function __construct(
        private MeasurementUnitRepository $units,
        private MeasurementUnitAliasRepository $aliases,
        private ProductRepository $products,
        private ProductNameNormalizer $normalizer,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function findOrCreateProduct(
        string $title,
        ?string $unitTitle,
        ?string $expectedProductId,
        ?string $expectedMetricId,
        ?string $expectedMetricRate,
        string $targetMetricRate,
        User $actor,
    ): Product {
        $unit = $this->resolveMeasurementUnit($unitTitle);
        if ($unit === null || $unit->getId() === null || ($expectedMetricId !== null && $expectedMetricId !== $unit->getId())) {
            throw new CatalogException('Единица измерения изменилась после предпросмотра.', Response::HTTP_CONFLICT, 'catalog_publication_stale');
        }
        $this->entityManager->lock($unit, \Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);
        $this->entityManager->refresh($unit);
        if ($unit->getDeletedAt() !== null) {
            throw new CatalogException('Единица измерения удалена после предпросмотра.', Response::HTTP_CONFLICT, 'catalog_publication_stale');
        }

        $normalized = $this->normalizer->normalize($title);
        if ($normalized === '') {
            throw new CatalogException('Название товара пустое.', Response::HTTP_CONFLICT, 'catalog_publication_stale');
        }
        $rate = $this->normalizeRate($targetMetricRate);
        $product = $this->products->findByNormalizedTitle($normalized);
        if ($product === null) {
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
            $this->entityManager->getConnection()->executeStatement(
                'INSERT INTO catalog_product (title, normalized_title, identity_key, metric_id, metric_rate, created_at, updated_at, user_created_id, user_updated_id, deleted_at) '
                .'VALUES (:title, :normalized, :key, :metric, :rate, :created, :updated, :actor, :actor, NULL) '
                .'ON CONFLICT (identity_key) DO NOTHING',
                [
                    'title' => trim($title),
                    'normalized' => $normalized,
                    'key' => $this->normalizer->identityKey($normalized),
                    'metric' => $unit->getId(),
                    'rate' => $rate,
                    'created' => $now,
                    'updated' => $now,
                    'actor' => $actor->getId()->toRfc4122(),
                ],
                ['created' => Types::DATETIME_IMMUTABLE, 'updated' => Types::DATETIME_IMMUTABLE],
            );
            $product = $this->products->findByNormalizedTitle($normalized);
        }
        if ($product === null) {
            throw new CatalogException('Не удалось создать товар каталога.', Response::HTTP_CONFLICT, 'catalog_publication_failed');
        }
        $this->entityManager->lock($product, \Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);
        $this->entityManager->refresh($product);
        if ($product->getDeletedAt() !== null
            || $product->getMetric()->getId() !== $unit->getId()
            || ($expectedProductId !== null && $product->getId() !== $expectedProductId)
            || ($expectedMetricId !== null && $product->getMetric()->getId() !== $expectedMetricId)
            || ($expectedMetricRate !== null && !$this->ratesEqual($product->getMetricRate(), $expectedMetricRate))
            || !$this->ratesEqual($product->getMetricRate(), $rate)) {
            throw new CatalogException('Товар каталога изменился после предпросмотра.', Response::HTTP_CONFLICT, 'catalog_publication_stale');
        }

        return $product;
    }

    public function resolveMeasurementUnit(?string $title): ?MeasurementUnit
    {
        $normalized = $title === null ? '' : $this->normalizer->normalize($title);
        if ($normalized === '') {
            return null;
        }
        $unit = $this->units->findActiveByNormalizedTitle($normalized)
            ?? $this->aliases->findByNormalizedAlias($normalized)?->getUnit();

        return $unit !== null && $unit->getDeletedAt() === null ? $unit : null;
    }

    private function normalizeRate(string $rate): string
    {
        if (!preg_match('/^(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,6})?$/', $rate)) {
            throw new CatalogException('Норма товара некорректна.', Response::HTTP_CONFLICT, 'catalog_publication_stale');
        }

        /** @var numeric-string&non-empty-string $numericRate */
        $numericRate = $rate;

        return bcadd($numericRate, '0', 6);
    }

    public function identityKey(string $title): string
    {
        return $this->normalizer->identityKey($this->normalizer->normalize($title));
    }

    private function ratesEqual(string $left, string $right): bool
    {
        if (!is_numeric($left) || !is_numeric($right)) {
            return false;
        }

        return bccomp($left, $right, 6) === 0;
    }
}
