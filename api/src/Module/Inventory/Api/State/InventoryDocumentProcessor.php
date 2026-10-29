<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Inventory\Api\Dto\InventoryDocumentRequest;
use Cortex\Module\Inventory\Api\Resource\InventoryDocumentResource;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Application\Service\InventoryDocumentManager;
use Cortex\Module\Inventory\Application\Service\InventoryDocumentResourceFactory;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryDocumentRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object|null, InventoryDocumentResource|null> */
final readonly class InventoryDocumentProcessor implements ProcessorInterface
{
    public function __construct(
        private InventoryDocumentRepository $documents,
        private InventoryDocumentManager $manager,
        private InventoryDocumentResourceFactory $resources,
        private Security $security
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ?InventoryDocumentResource
    {
        $actor = $this->security->getUser();
        if (!$actor instanceof User) {
            throw new InventoryException('Требуется авторизация.', Response::HTTP_UNAUTHORIZED, 'unauthorized');
        }
        if ($data instanceof InventoryDocumentRequest && $data->estimateVersionId !== null && !$this->security->isGranted('estimate.view')) {
            throw new InventoryException('Нет доступа к смете.', Response::HTTP_FORBIDDEN, 'estimate_view_denied');
        }
        if ($operation instanceof Post) {
            if (!$data instanceof InventoryDocumentRequest) {
                throw new \LogicException('Некорректные данные черновика.');
            }

            return $this->resources->create($this->manager->create($data, $actor));
        }
        $id = $uriVariables['id'] ?? null;
        $document = is_string($id) && CatalogId::isValid($id) ? $this->documents->find($id) : null;
        if ($document === null) {
            throw new InventoryException('Документ не найден.', Response::HTTP_NOT_FOUND, 'inventory_document_not_found');
        }
        if ($operation instanceof Delete) {
            $this->manager->delete($document);

            return null;
        }
        if (!$data instanceof InventoryDocumentRequest) {
            throw new \LogicException('Некорректные данные черновика.');
        }

        return $this->resources->create($this->manager->update($document, $data, $actor));
    }
}
