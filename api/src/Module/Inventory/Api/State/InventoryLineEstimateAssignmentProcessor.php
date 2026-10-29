<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Catalog\Domain\ValueObject\CatalogId;
use Cortex\Module\Estimate\Domain\Entity\EstimatePosition;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Module\Inventory\Api\Dto\InventoryLineEstimateAssignmentRequest;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Application\Service\InventoryDocumentLineResourceFactory;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryDocumentRepository;
use Cortex\Module\Inventory\Domain\Enum\InventoryDocumentStatus;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryDocumentLineRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object|null, list<\Cortex\Module\Inventory\Api\Resource\InventoryDocumentLineResource>> */
final readonly class InventoryLineEstimateAssignmentProcessor implements ProcessorInterface
{
    public function __construct(private EntityManagerInterface $em, private InventoryDocumentRepository $documents, private InventoryDocumentLineRepository $lines, private InventoryDocumentLineResourceFactory $factory) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): array
    {
        if (!$data instanceof InventoryLineEstimateAssignmentRequest) {
            throw new \LogicException('Некорректный запрос привязки строк.');
        }
        $id = (string) ($uriVariables['documentId'] ?? '');
        $document = CatalogId::isValid($id) ? $this->documents->find($id) : null;
        if ($document === null) {
            throw new InventoryException('Документ не найден.', Response::HTTP_NOT_FOUND, 'inventory_document_not_found');
        }
        return $this->em->wrapInTransaction(function () use ($document, $data): array {
            $this->em->refresh($document, LockMode::PESSIMISTIC_WRITE);
            if ($document->getStatus() !== InventoryDocumentStatus::Draft) {
                throw new InventoryException('Изменять можно только черновик.', Response::HTTP_CONFLICT, 'inventory_document_immutable');
            }
            $position = null;
            if ($data->estimatePositionId !== null) {
                $position = CatalogId::isValid($data->estimatePositionId) ? $this->em->find(EstimatePosition::class, $data->estimatePositionId) : null;
                if (!$position instanceof EstimatePosition || $position->getType() !== EstimateImportRowType::Material || $document->getEstimateVersion() === null || !$position->getVersion()->getId()->equals($document->getEstimateVersion()->getId())) {
                    throw new InventoryException('Позиция материала не принадлежит выбранной версии сметы.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_estimate_position_invalid');
                }
            }
            $selected = [];
            foreach (array_unique($data->lineIds) as $id) {
                $line = CatalogId::isValid($id) ? $this->lines->findForDocumentById($document, $id) : null;
                if ($line === null) {
                    throw new InventoryException('Строка документа не найдена.', Response::HTTP_NOT_FOUND, 'inventory_document_line_not_found');
                }
                $selected[] = $line;
            }
            foreach ($selected as $line) {
                $line->setEstimatePosition($position);
            }
            $this->em->flush();
            return array_map($this->factory->create(...), $selected);
        });
    }
}
