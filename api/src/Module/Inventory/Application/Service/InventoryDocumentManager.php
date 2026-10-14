<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Application\Service;

use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\FileStorage\Application\Service\StoredFileService;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Inventory\Api\Dto\InventoryDocumentRequest;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Domain\Entity\InventoryDocument;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryDocumentLineRepository;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryDocumentRepository;
use Cortex\Module\Inventory\Infrastructure\Doctrine\WarehouseRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final readonly class InventoryDocumentManager
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private WarehouseRepository $warehouses,
        private InventoryDocumentRepository $documents,
        private InventoryDocumentLineRepository $lines,
        private StoredFileService $files,
    ) {
    }

    public function create(InventoryDocumentRequest $data, User $actor): InventoryDocument
    {
        $date = $this->date($data->documentDate);
        $number = trim($data->number);
        $key = $this->requestKey($data->requestKey);
        $file = $this->file($data->sourceFileId, $actor);
        $warehouse = $this->activeWarehouse($data->warehouseId);

        return $this->entityManager->wrapInTransaction(function () use ($actor, $date, $number, $key, $file, $warehouse): InventoryDocument {
            if ($key !== null) {
                $this->entityManager->getConnection()->executeQuery('SELECT pg_advisory_xact_lock(hashtextextended(:key, 0))', ['key' => $key]);
                $existing = $this->documents->findByRequestKey($key);
                if ($existing !== null) {
                    if ($existing->getWarehouse()->getId() !== $warehouse->getId()
                        || $existing->getNumber() !== $number
                        || $existing->getDocumentDate()->format('Y-m-d') !== $date->format('Y-m-d')
                        || $existing->getSourceFile()?->getId()->toRfc4122() !== $file?->getId()->toRfc4122()) {
                        throw new InventoryException(
                            'Ключ запроса уже использован с другими данными.',
                            Response::HTTP_CONFLICT,
                            'inventory_request_key_conflict'
                        );
                    }

                    return $existing;
                }
            }
            $this->entityManager->lock($warehouse, LockMode::PESSIMISTIC_WRITE);
            $this->entityManager->refresh($warehouse);
            if ($warehouse->getDeletedAt() !== null) {
                throw new InventoryException('Склад удалён.', Response::HTTP_CONFLICT, 'warehouse_unavailable');
            }
            $document = new InventoryDocument($warehouse, $number, $date, $file, $key, $actor);
            $this->entityManager->persist($document);
            $this->entityManager->flush();

            return $document;
        });
    }

    private function date(string $value): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date instanceof \DateTimeImmutable || $date->format('Y-m-d') !== $value) {
            throw new InventoryException(
                'Дата документа должна быть в формате YYYY-MM-DD.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                'inventory_document_date_invalid'
            );
        }

        return $date;
    }

    private function requestKey(?string $key): ?string
    {
        $key = trim((string)$key);
        if ($key === '') {
            return null;
        }
        if (mb_strlen($key) > 100) {
            throw new InventoryException('Ключ запроса слишком длинный.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_request_key_invalid');
        }

        return $key;
    }

    private function file(?string $id, User $actor): ?\Cortex\Module\FileStorage\Domain\Entity\StoredFile
    {
        if ($id === null || trim($id) === '') {
            return null;
        }
        if (!Uuid::isValid($id)) {
            throw new InventoryException('Идентификатор файла некорректен.', Response::HTTP_UNPROCESSABLE_ENTITY, 'file_id_invalid');
        }
        $file = $this->files->get(Uuid::fromString($id));
        if (!$actor->hasPermission('file.view') && $file->getUploadedById() !== $actor->getId()) {
            throw new InventoryException('Нет доступа к приложенному файлу.', Response::HTTP_FORBIDDEN, 'file_access_denied');
        }

        return $file;
    }

    private function activeWarehouse(string $id): \Cortex\Module\Inventory\Domain\Entity\Warehouse
    {
        if (!CatalogId::isValid($id)) {
            throw new InventoryException('Идентификатор склада некорректен.', Response::HTTP_UNPROCESSABLE_ENTITY, 'warehouse_not_found');
        }

        return $this->warehouses->findActive($id)
            ?? throw new InventoryException('Склад не найден.', Response::HTTP_UNPROCESSABLE_ENTITY, 'warehouse_not_found');
    }

    public function update(InventoryDocument $document, InventoryDocumentRequest $data, User $actor): InventoryDocument
    {
        return $this->entityManager->wrapInTransaction(function () use ($document, $data, $actor): InventoryDocument {
            $this->entityManager->lock($document, LockMode::PESSIMISTIC_WRITE);
            $this->entityManager->refresh($document);
            $warehouse = $this->activeWarehouse($data->warehouseId);
            $this->entityManager->lock($warehouse, LockMode::PESSIMISTIC_WRITE);
            $this->entityManager->refresh($warehouse);
            if ($warehouse->getDeletedAt() !== null) {
                throw new InventoryException('Склад удалён.', Response::HTTP_CONFLICT, 'warehouse_unavailable');
            }
            $file = $this->file($data->sourceFileId, $actor);
            $document->updateDraft($warehouse, trim($data->number), $this->date($data->documentDate), $file, $actor);
            $this->entityManager->flush();

            return $document;
        });
    }

    public function delete(InventoryDocument $document): void
    {
        $this->entityManager->wrapInTransaction(function () use ($document): void {
            $this->entityManager->lock($document, LockMode::PESSIMISTIC_WRITE);
            $this->entityManager->refresh($document);
            if ($document->getStatus() !== \Cortex\Module\Inventory\Domain\Enum\InventoryDocumentStatus::Draft
                || $document->getType() !== \Cortex\Module\Inventory\Domain\Enum\InventoryDocumentType::Receipt) {
                throw new InventoryException('Удалять можно только черновик прихода.', Response::HTTP_CONFLICT, 'inventory_document_immutable');
            }
            foreach ($this->lines->findForDocument($document) as $line) {
                $this->entityManager->remove($line);
            }
            $this->entityManager->remove($document);
            $this->entityManager->flush();
        });
    }

    public function findDraft(string $id): InventoryDocument
    {
        if (!CatalogId::isValid($id)) {
            throw new InventoryException('Идентификатор документа некорректен.', Response::HTTP_NOT_FOUND, 'inventory_document_not_found');
        }

        return $this->documents->findActiveDraft($id)
            ?? throw new InventoryException('Черновик приёма не найден.', Response::HTTP_NOT_FOUND, 'inventory_document_not_found');
    }
}
