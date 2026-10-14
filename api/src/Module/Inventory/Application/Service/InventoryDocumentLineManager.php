<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Application\Service;

use Cortex\Module\Catalog\Domain\Entity\Product;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Catalog\Infrastructure\Doctrine\ProductRepository;
use Cortex\Module\Inventory\Api\Dto\InventoryDocumentLineRequest;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Domain\Entity\InventoryDocument;
use Cortex\Module\Inventory\Domain\Entity\InventoryDocumentLine;
use Cortex\Module\Inventory\Domain\Enum\InventoryDocumentStatus;
use Cortex\Module\Inventory\Domain\Enum\InventoryDocumentType;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryDocumentLineRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

final readonly class InventoryDocumentLineManager
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ProductRepository $products,
        private InventoryDocumentLineRepository $lines
    ) {
    }

    public function create(InventoryDocument $document, InventoryDocumentLineRequest $data): InventoryDocumentLine
    {
        return $this->entityManager->wrapInTransaction(function () use ($document, $data): InventoryDocumentLine {
            $this->lockDraft($document);
            $product = $this->activeProduct($data->productId);
            $line = new InventoryDocumentLine(
                $document,
                $this->lines->nextLineNumber($document),
                $product,
                $this->quantity($data->quantity),
                $product->getMetric()
            );
            $this->entityManager->persist($line);
            $this->entityManager->flush();

            return $line;
        });
    }

    private function lockDraft(InventoryDocument $document): void
    {
        $this->entityManager->lock($document, LockMode::PESSIMISTIC_WRITE);
        $this->entityManager->refresh($document);
        $warehouse = $document->getWarehouse();
        $this->entityManager->lock($warehouse, LockMode::PESSIMISTIC_WRITE);
        $this->entityManager->refresh($warehouse);
        if ($document->getStatus() !== InventoryDocumentStatus::Draft || $document->getType() !== InventoryDocumentType::Receipt
            || $warehouse->getDeletedAt() !== null) {
            throw new InventoryException('Изменять можно только черновик прихода на активном складе.', Response::HTTP_CONFLICT, 'inventory_document_immutable');
        }
    }

    private function activeProduct(string $id): Product
    {
        if (!CatalogId::isValid($id)) {
            throw new InventoryException('Идентификатор товара некорректен.', Response::HTTP_UNPROCESSABLE_ENTITY, 'product_id_invalid');
        }
        $product = $this->products->findActive($id);
        if ($product === null) {
            throw new InventoryException('Товар каталога не найден.', Response::HTTP_UNPROCESSABLE_ENTITY, 'product_not_found');
        }
        $this->entityManager->lock($product, LockMode::PESSIMISTIC_WRITE);
        $this->entityManager->refresh($product);
        $metric = $product->getMetric();
        $this->entityManager->lock($metric, LockMode::PESSIMISTIC_WRITE);
        $this->entityManager->refresh($metric);
        if ($product->getDeletedAt() !== null || $metric->getDeletedAt() !== null) {
            throw new InventoryException('Товар или его единица измерения удалены.', Response::HTTP_CONFLICT, 'product_unavailable');
        }

        return $product;
    }

    private function quantity(string $value): string
    {
        if (!preg_match('/^(?:0|[1-9][0-9]{0,13})(?:\.[0-9]{1,4})?$/', $value) || !is_numeric($value) || bccomp($value, '0', 4) <= 0) {
            throw new InventoryException(
                'Количество должно быть положительным числом с точностью до 4 знаков.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                'inventory_quantity_invalid'
            );
        }

        return bcadd($value, '0', 4);
    }

    public function update(InventoryDocument $document, InventoryDocumentLine $line, InventoryDocumentLineRequest $data): InventoryDocumentLine
    {
        return $this->entityManager->wrapInTransaction(function () use ($document, $line, $data): InventoryDocumentLine {
            $this->lockDraft($document);
            $product = $this->activeProduct($data->productId);
            if ($line->getDocument() !== $document) {
                throw new InventoryException('Строка не принадлежит документу.', Response::HTTP_NOT_FOUND, 'inventory_document_line_not_found');
            }
            $line->update($product, $this->quantity($data->quantity), $product->getMetric());
            $this->entityManager->flush();

            return $line;
        });
    }

    public function delete(InventoryDocument $document, InventoryDocumentLine $line): void
    {
        $this->entityManager->wrapInTransaction(function () use ($document, $line): void {
            $this->lockDraft($document);
            if ($line->getDocument() !== $document) {
                throw new InventoryException('Строка не принадлежит документу.', Response::HTTP_NOT_FOUND, 'inventory_document_line_not_found');
            }
            $this->entityManager->remove($line);
            $this->entityManager->flush();
        });
    }
}
