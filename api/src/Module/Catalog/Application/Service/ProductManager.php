<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Application\Service;

use Cortex\Module\Catalog\Api\Dto\ProductRequest;
use Cortex\Module\Catalog\Api\Dto\ProductUpdateRequest;
use Cortex\Module\Catalog\Application\Contract\CatalogProductUsageCheckerInterface;
use Cortex\Module\Catalog\Application\Exception\CatalogException;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Catalog\Domain\Entity\Product;
use Cortex\Module\Catalog\Infrastructure\Doctrine\MeasurementUnitRepository;
use Cortex\Module\Catalog\Infrastructure\Doctrine\ProductRepository;
use Cortex\Module\Identity\Domain\Entity\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\Response;

final readonly class ProductManager
{
    /** @param iterable<CatalogProductUsageCheckerInterface> $usageCheckers */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ProductRepository $products,
        private MeasurementUnitRepository $units,
        private ProductNameNormalizer $normalizer,
        #[AutowireIterator('catalog.product_usage_checker')]
        private iterable $usageCheckers,
    ) {
    }

    public function create(ProductRequest $data, User $actor): Product
    {
        $unit = $this->units->findActive($data->metricId);
        if ($unit === null) {
            throw new CatalogException('Единица измерения не найдена.', Response::HTTP_UNPROCESSABLE_ENTITY, 'metric_not_found');
        }
        [$title, $normalized, $key] = $this->identity($data->title);
        $this->assertUnique($normalized, $unit);
        $product = new Product($title, $normalized, $key, $unit, $this->normalizeRate($data->metricRate), $actor);
        $this->entityManager->persist($product);
        $this->flushUnique();

        return $product;
    }

    /** @return array{string, string, string} */
    private function identity(string $title): array
    {
        $title = trim($title);
        $normalized = $this->normalizer->normalize($title);
        if ($normalized === '') {
            throw new CatalogException('Название товара не может быть пустым.', Response::HTTP_UNPROCESSABLE_ENTITY, 'product_title_invalid');
        }

        return [$title, $normalized, $this->normalizer->identityKey($normalized)];
    }

    private function assertUnique(string $normalized, MeasurementUnit $unit, ?Product $current = null): void
    {
        $existing = $this->products->findByNormalizedTitle($normalized);
        if ($existing === null || $existing === $current) {
            return;
        }
        if ($existing->getDeletedAt() !== null) {
            throw new CatalogException('Товар с таким названием ранее удалён.', Response::HTTP_CONFLICT, 'catalog_product_deleted');
        }
        if ($existing->getMetric() !== $unit) {
            throw new CatalogException(
                'Товар с таким названием уже зарегистрирован в другой единице измерения.',
                Response::HTTP_CONFLICT,
                'product_unit_conflict'
            );
        }
        throw new CatalogException('Товар с таким названием уже существует.', Response::HTTP_CONFLICT, 'product_duplicate');
    }

    /** @return numeric-string */
    private function normalizeRate(string $rate): string
    {
        if (!preg_match('/^(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,6})?$/', $rate)) {
            throw new CatalogException(
                'Норма должна быть неотрицательным числом с точностью до 6 знаков.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                'metric_rate_invalid'
            );
        }
        /** @var numeric-string&non-empty-string $numericRate */
        $numericRate = $rate;

        return bcadd($numericRate, '0', 6);
    }

    private function flushUnique(): void
    {
        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException $exception) {
            throw new CatalogException('Товар с таким названием уже существует.', Response::HTTP_CONFLICT, 'product_duplicate', $exception);
        }
    }

    public function update(Product $product, ProductUpdateRequest $data, User $actor): Product
    {
        [$title, $normalized, $key] = $this->identity($data->title);
        $this->assertUnique($normalized, $product->getMetric(), $product);
        $product->update($title, $normalized, $key, $this->normalizeRate($data->metricRate), $actor);
        $this->flushUnique();

        return $product;
    }

    public function delete(Product $product, User $actor): void
    {
        $this->entityManager->wrapInTransaction(function () use ($product, $actor): void {
            $this->entityManager->lock($product, LockMode::PESSIMISTIC_WRITE);
            $this->entityManager->refresh($product);
            foreach ($this->usageCheckers as $checker) {
                if ($checker->isUsed($product)) {
                    throw new CatalogException(
                        'Товар используется складскими или сметными документами и не может быть удалён.',
                        Response::HTTP_CONFLICT,
                        'product_in_use'
                    );
                }
            }
            $product->delete($actor);
            $this->entityManager->flush();
        });
    }
}
