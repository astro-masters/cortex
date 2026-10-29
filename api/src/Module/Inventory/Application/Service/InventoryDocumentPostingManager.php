<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Application\Service;

use Cortex\Module\Catalog\Domain\Entity\Product;
use Cortex\Module\Catalog\Application\Service\ProductNameNormalizer;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Module\Catalog\Infrastructure\Doctrine\ProductRepository;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Domain\Entity\InventoryDocument;
use Cortex\Module\Inventory\Domain\Entity\InventoryDocumentLine;
use Cortex\Module\Inventory\Domain\Entity\StockBalance;
use Cortex\Module\Inventory\Domain\Entity\StockMovement;
use Cortex\Module\Inventory\Domain\Entity\Warehouse;
use Cortex\Module\Inventory\Domain\Entity\WarehouseProduct;
use Cortex\Module\Inventory\Domain\Enum\InventoryDocumentStatus;
use Cortex\Module\Inventory\Domain\Enum\InventoryDocumentType;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryDocumentLineRepository;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryDocumentRepository;
use Cortex\Module\Inventory\Infrastructure\Doctrine\StockBalanceRepository;
use Cortex\Module\Inventory\Infrastructure\Doctrine\WarehouseProductRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

readonly class InventoryDocumentPostingManager
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private InventoryDocumentRepository $documents,
        private InventoryDocumentLineRepository $lines,
        private ProductRepository $productRepository,
        private ProductNameNormalizer $normalizer,
        private WarehouseProductRepository $warehouseProducts,
        private StockBalanceRepository $balances,
    ) {
    }

    public function post(InventoryDocument $document, User $actor): InventoryDocument
    {
        return $this->entityManager->wrapInTransaction(function () use ($document, $actor): InventoryDocument {
            $this->entityManager->refresh($document, LockMode::PESSIMISTIC_WRITE);
            if ($document->getStatus() === InventoryDocumentStatus::Posted) {
                return $document;
            }
            if ($document->getType() !== InventoryDocumentType::Receipt) {
                throw new InventoryException('Провести можно только черновик прихода.', Response::HTTP_CONFLICT, 'inventory_document_not_draft_receipt');
            }

            $warehouse = $document->getWarehouse();
            $this->entityManager->refresh($warehouse, LockMode::PESSIMISTIC_WRITE);
            if ($warehouse->getDeletedAt() !== null) {
                throw new InventoryException('Нельзя провести документ на удалённый склад.', Response::HTTP_CONFLICT, 'inventory_warehouse_deleted');
            }
            $lines = $this->lines->findForDocument($document);
            if ($lines === []) {
                throw new InventoryException(
                    'Для проведения в документе должна быть хотя бы одна строка.',
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                    'inventory_document_empty'
                );
            }
            foreach ($lines as $line) {
                $position = $line->getEstimatePosition();
                if ($position !== null && ($position->getType() !== EstimateImportRowType::Material || $document->getEstimateVersion() === null || !$position->getVersion()->getId()->equals($document->getEstimateVersion()->getId()))) {
                    throw new InventoryException('Позиция сметы в строке '.$line->getLineNumber().' не принадлежит выбранной версии.', Response::HTTP_CONFLICT, 'inventory_estimate_position_invalid');
                }
            }
            $this->resolveProducts($lines, $actor);
            $products = $this->lockProducts($lines, false);
            $pairs = $this->validateReceiptLines($lines, $products);
            $warehouseProductByProduct = $this->lockReceiptBalances($warehouse, $pairs);

            foreach ($lines as $line) {
                [$pair, $balance] = $warehouseProductByProduct[(string)$line->getProduct()->getId()];
                $balance->changeBy($line->getQuantity());
                $this->entityManager->persist(new StockMovement($line, $pair, $line->getQuantity(), $actor));
            }
            $document->markPosted($actor);
            $this->entityManager->flush();

            return $document;
        });
    }

    /** @param list<InventoryDocumentLine> $lines */
    private function resolveProducts(array $lines, User $actor): void
    {
        $pending = [];
        foreach ($lines as $line) {
            if ($line->getOptionalProduct() === null) {
                $normalized = $this->normalizer->normalize($line->getTitle());
                $pending[$this->normalizer->identityKey($normalized)][] = [$line, $normalized];
            }
        }
        ksort($pending);
        foreach ($pending as $key => $entries) {
            $this->entityManager->getConnection()->executeStatement('SELECT pg_advisory_xact_lock(hashtextextended(:key, 0))', ['key' => 'inventory-product-'.$key]);
            foreach ($entries as [$line, $normalized]) {
                $metric = $line->getMetric();
                $this->entityManager->refresh($metric, LockMode::PESSIMISTIC_WRITE);
                if ($metric->getDeletedAt() !== null) {
                    throw new InventoryException('Единица строки '.$line->getLineNumber().' удалена.', Response::HTTP_CONFLICT, 'inventory_line_metric_deleted');
                }
                $this->productRepository->insertIfAbsent($line->getTitle(), $normalized, $key, $metric, '1.000000', $actor);
                $product = $this->productRepository->findByIdentityKey($key);
                if ($product === null || $product->getDeletedAt() !== null || $product->getMetric()->getId() !== $metric->getId()) {
                    throw new InventoryException('Конфликт товара или единицы в строке '.$line->getLineNumber().'.', Response::HTTP_CONFLICT, 'inventory_line_product_conflict');
                }
                $line->assignProduct($product);
            }
        }
    }

    /**
     * @param list<InventoryDocumentLine> $lines
     *
     * @return array<string, Product>
     */
    private function lockProducts(array $lines, bool $allowDeleted): array
    {
        $ids = [];
        foreach ($lines as $line) {
            if ($line->getOptionalProduct() === null) {
                throw new InventoryException('Для проведения строки необходимо определить товар.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_line_product_required');
            }
            $ids[(string)$line->getProduct()->getId()] = $line->getProduct();
        }
        ksort($ids, SORT_NATURAL);
        $products = [];
        foreach ($ids as $id => $reference) {
            $product = $this->productRepository->find($id);
            if ($product === null) {
                throw new InventoryException('Товар строки не найден.', Response::HTTP_CONFLICT, 'inventory_product_not_found');
            }
            $this->entityManager->refresh($product, LockMode::PESSIMISTIC_WRITE);
            if (!$allowDeleted && $product->getDeletedAt() !== null) {
                throw new InventoryException('Товар уже удалён.', Response::HTTP_CONFLICT, 'inventory_product_deleted');
            }
            $this->entityManager->refresh($product->getMetric(), LockMode::PESSIMISTIC_WRITE);
            $products[$id] = $product;
        }

        return $products;
    }

    /**
     * @param list<InventoryDocumentLine> $lines
     * @param array<string, Product> $products
     * @return array<string, Product>
     */
    private function validateReceiptLines(array $lines, array $products): array
    {
        $pairs = [];
        foreach ($lines as $line) {
            $product = $products[(string)$line->getProduct()->getId()];
            if ($product->getDeletedAt() !== null || $product->getMetric()->getDeletedAt() !== null) {
                throw new InventoryException(
                    'Провести документ с удалённым товаром или единицей нельзя.',
                    Response::HTTP_CONFLICT,
                    'inventory_product_deleted'
                );
            }
            if ($line->getMetric()->getId() !== $product->getMetric()->getId()) {
                throw new InventoryException(
                    'Единица строки должна совпадать с единицей товара.',
                    Response::HTTP_CONFLICT,
                    'inventory_product_metric_mismatch'
                );
            }
            $pairs[(string)$product->getId()] = $product;
        }

        ksort($pairs, SORT_NATURAL);

        return $pairs;
    }

    /**
     * @param array<string, Product> $products
     * @return array<string, array{WarehouseProduct, StockBalance}>
     */
    private function lockReceiptBalances(Warehouse $warehouse, array $products): array
    {
        $balances = [];
        foreach ($products as $productId => $product) {
            $pair = $this->warehouseProducts->findForPair($warehouse, $product);
            if ($pair === null) {
                $pair = new WarehouseProduct($warehouse, $product);
                $this->entityManager->persist($pair);
                $this->entityManager->flush();
            }
            $balance = $this->balances->findForWarehouseProduct($pair);
            if ($balance === null) {
                $balance = new StockBalance($pair);
                $this->entityManager->persist($balance);
                $this->entityManager->flush();
            }
            $this->entityManager->refresh($balance, LockMode::PESSIMISTIC_WRITE);
            $balances[$productId] = [$pair, $balance];
        }

        return $balances;
    }

    public function reverse(InventoryDocument $source, string $reason, User $actor): InventoryDocument
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 1000) {
            throw new InventoryException(
                'Укажите причину отмены прихода длиной не более 1000 символов.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                'inventory_reversal_reason_invalid'
            );
        }

        return $this->entityManager->wrapInTransaction(function () use ($source, $reason, $actor): InventoryDocument {
            $this->entityManager->refresh($source, LockMode::PESSIMISTIC_WRITE);
            $existing = $this->documents->findByReversesDocument($source);
            if ($existing !== null) {
                return $existing;
            }
            if ($source->getType() !== InventoryDocumentType::Receipt || $source->getStatus() !== InventoryDocumentStatus::Posted) {
                throw new InventoryException('Отменить можно только проведённый приход.', Response::HTTP_CONFLICT, 'inventory_document_not_posted_receipt');
            }

            $warehouse = $source->getWarehouse();
            $this->entityManager->refresh($warehouse, LockMode::PESSIMISTIC_WRITE);
            $sourceLines = $this->lines->findForDocument($source);
            $products = $this->lockProducts($sourceLines, true);
            $balancesByProduct = $this->lockReversalBalances($warehouse, $products, $this->sumQuantities($sourceLines));

            $reversal = InventoryDocument::reversal($source, $reason, $actor);
            $this->entityManager->persist($reversal);
            $reversalLines = $this->createReversalLines($reversal, $sourceLines);
            $this->entityManager->flush();
            foreach ($reversalLines as $line) {
                [$pair, $balance] = $balancesByProduct[(string)$line->getProduct()->getId()];
                /** @var numeric-string $quantity */
                $quantity = $line->getQuantity();
                $delta = bcsub('0', $quantity, 4);
                $balance->changeBy($delta);
                $this->entityManager->persist(new StockMovement($line, $pair, $delta, $actor));
            }
            $this->entityManager->flush();

            return $reversal;
        });
    }

    /**
     * @param list<InventoryDocumentLine> $lines
     * @return array<string, numeric-string>
     */
    private function sumQuantities(array $lines): array
    {
        $totals = [];
        foreach ($lines as $line) {
            $productId = (string)$line->getProduct()->getId();
            /** @var numeric-string $lineQuantity */
            $lineQuantity = $line->getQuantity();
            /** @var numeric-string|null $previousTotal */
            $previousTotal = $totals[$productId] ?? null;
            $totals[$productId] = $previousTotal !== null ? bcadd($previousTotal, $lineQuantity, 4) : $lineQuantity;
        }
        ksort($totals, SORT_NATURAL);

        return $totals;
    }

    /**
     * @param array<string, Product> $products
     * @param array<string, numeric-string> $totals
     * @return array<string, array{WarehouseProduct, StockBalance}>
     */
    private function lockReversalBalances(Warehouse $warehouse, array $products, array $totals): array
    {
        $balances = [];
        foreach ($totals as $productId => $quantity) {
            $pair = $this->warehouseProducts->findForPair($warehouse, $products[$productId]);
            if ($pair === null) {
                throw new InventoryException('Невозможно отменить приход: складская связь не найдена.', Response::HTTP_CONFLICT, 'inventory_balance_missing');
            }
            $balance = $this->balances->findForWarehouseProduct($pair);
            if ($balance === null) {
                throw new InventoryException('Невозможно отменить приход: остаток не найден.', Response::HTTP_CONFLICT, 'inventory_balance_missing');
            }
            $this->entityManager->refresh($balance, LockMode::PESSIMISTIC_WRITE);
            /** @var numeric-string $available */
            $available = $balance->getQuantity();
            if (bccomp($available, $quantity, 4) < 0) {
                throw new InventoryException('Недостаточно остатка для отмены прихода.', Response::HTTP_CONFLICT, 'inventory_insufficient_balance');
            }
            $balances[$productId] = [$pair, $balance];
        }

        return $balances;
    }

    /**
     * @param list<InventoryDocumentLine> $sourceLines
     * @return list<InventoryDocumentLine>
     */
    private function createReversalLines(InventoryDocument $reversal, array $sourceLines): array
    {
        $lines = [];
        foreach ($sourceLines as $sourceLine) {
            $line = new InventoryDocumentLine(
                $reversal,
                $sourceLine->getLineNumber(),
                $sourceLine->getProduct(),
                $sourceLine->getQuantity(),
                $sourceLine->getMetric(),
                $sourceLine->getTitle()
            );
            $line->setEstimatePosition($sourceLine->getEstimatePosition());
            $line->setZone($sourceLine->getZone());
            $sourceData = $sourceLine->getSourceData();
            if ($sourceData['sourceLineNumber'] !== null && $sourceData['sourceTitle'] !== null && $sourceData['sourceUnit'] !== null && $sourceData['sourceQuantity'] !== null) {
                $line->setSourceData($sourceData['sourceLineNumber'], $sourceData['sourceTitle'], $sourceData['sourceUnit'], $sourceData['sourceQuantity'], $sourceData['sourcePrice'], $sourceData['sourceVat']);
            }
            $this->entityManager->persist($line);
            $lines[] = $line;
        }

        return $lines;
    }
}
