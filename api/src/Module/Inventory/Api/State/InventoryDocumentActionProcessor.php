<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Inventory\Api\Dto\InventoryReversalRequest;
use Cortex\Module\Inventory\Api\Resource\InventoryDocumentResource;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Application\Service\InventoryDocumentPostingManager;
use Cortex\Module\Inventory\Application\Service\InventoryDocumentResourceFactory;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryDocumentRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object, InventoryDocumentResource> */
final readonly class InventoryDocumentActionProcessor implements ProcessorInterface
{
    public function __construct(
        private InventoryDocumentRepository $documents,
        private InventoryDocumentPostingManager $posting,
        private InventoryDocumentResourceFactory $resources,
        private Security $security,
    ) {
    }

    public function process(mixed $data, \ApiPlatform\Metadata\Operation $operation, array $uriVariables = [], array $context = []): InventoryDocumentResource
    {
        $actor = $this->security->getUser();
        if (!$actor instanceof User) {
            throw new InventoryException('Требуется авторизация.', Response::HTTP_UNAUTHORIZED, 'unauthorized');
        }
        $id = $uriVariables['id'] ?? null;
        $document = is_string($id) && CatalogId::isValid($id) ? $this->documents->find($id) : null;
        if ($document === null) {
            throw new InventoryException('Документ не найден.', Response::HTTP_NOT_FOUND, 'inventory_document_not_found');
        }
        if ($data instanceof InventoryReversalRequest) {
            return $this->resources->create($this->posting->reverse($document, $data->reason, $actor));
        }

        return $this->resources->create($this->posting->post($document, $actor));
    }
}
