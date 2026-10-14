<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Catalog\Api\State\CatalogPaginator;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Inventory\Application\Service\InventoryDocumentResourceFactory;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryDocumentRepository;

/** @implements ProviderInterface<object> */
final readonly class InventoryDocumentProvider implements ProviderInterface
{
    public function __construct(private InventoryDocumentRepository $documents, private InventoryDocumentResourceFactory $resources)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof GetCollection) {
            $page = max(1, (int)($context['filters']['page'] ?? 1));
            $size = min(100, max(1, (int)($context['filters']['itemsPerPage'] ?? 30)));

            return new CatalogPaginator(
                array_map($this->resources->create(...), $this->documents->findPage($page, $size)),
                $page,
                $size,
                $this->documents->countAll()
            );
        }
        $id = $uriVariables['id'] ?? null;
        $document = is_string($id) && CatalogId::isValid($id) ? $this->documents->find($id) : null;

        return $document === null ? null : $this->resources->create($document);
    }
}
