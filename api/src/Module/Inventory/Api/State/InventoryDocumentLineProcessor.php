<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Inventory\Api\Dto\InventoryDocumentLineRequest;
use Cortex\Module\Inventory\Api\Resource\InventoryDocumentLineResource;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Application\Service\InventoryDocumentLineManager;
use Cortex\Module\Inventory\Application\Service\InventoryDocumentLineResourceFactory;
use Cortex\Module\Inventory\Application\Service\InventoryDocumentManager;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryDocumentLineRepository;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object|null, InventoryDocumentLineResource|null> */
final readonly class InventoryDocumentLineProcessor implements ProcessorInterface
{
    public function __construct(
        private InventoryDocumentManager $documents,
        private InventoryDocumentLineRepository $lines,
        private InventoryDocumentLineManager $manager,
        private InventoryDocumentLineResourceFactory $resources
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ?InventoryDocumentLineResource
    {
        $documentId = $uriVariables['documentId'] ?? null;
        $document = is_string($documentId) ? $this->documents->findDraft($documentId) : null;
        if ($document === null) {
            throw new InventoryException('Документ не найден.', Response::HTTP_NOT_FOUND, 'inventory_document_not_found');
        }
        if ($operation instanceof Post) {
            if (!$data instanceof InventoryDocumentLineRequest) {
                throw new \LogicException('Некорректные данные строки.');
            }

            return $this->resources->create($this->manager->create($document, $data));
        }
        $lineId = $uriVariables['id'] ?? null;
        $line = is_string($lineId) && CatalogId::isValid($lineId) ? $this->lines->findForDocumentById($document, $lineId) : null;
        if ($line === null) {
            throw new InventoryException('Строка документа не найдена.', Response::HTTP_NOT_FOUND, 'inventory_document_line_not_found');
        }
        if ($operation instanceof Delete) {
            $this->manager->delete($document, $line);

            return null;
        }
        if (!$data instanceof InventoryDocumentLineRequest) {
            throw new \LogicException('Некорректные данные строки.');
        }

        return $this->resources->create($this->manager->update($document, $line, $data));
    }
}
