<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Inventory\Api\Resource\InventoryDocumentLineResource;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Application\Service\InventoryDocumentLineResourceFactory;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryDocumentLineRepository;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryDocumentRepository;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProviderInterface<InventoryDocumentLineResource> */
final readonly class InventoryDocumentLineProvider implements ProviderInterface
{
    public function __construct(
        private InventoryDocumentRepository $documents,
        private InventoryDocumentLineRepository $lines,
        private InventoryDocumentLineResourceFactory $resources
    ) {
    }

    /** @return list<InventoryDocumentLineResource> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $documentId = $uriVariables['documentId'] ?? null;
        $document = is_string($documentId) && CatalogId::isValid($documentId) ? $this->documents->find($documentId) : null;
        if ($document === null) {
            throw new InventoryException('Документ не найден.', Response::HTTP_NOT_FOUND, 'inventory_document_not_found');
        }

        return array_map($this->resources->create(...), $this->lines->findForDocument($document));
    }
}
