<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Application\Service;

use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Inventory\Api\Dto\InventoryDocumentRequest;
use Cortex\Module\Inventory\Api\Resource\UpdDraftResource;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Inventory\Domain\Entity\InventoryDocumentLine;
use Cortex\Module\Inventory\Domain\Entity\UpdReceiptDraft;
use Cortex\Module\Inventory\Infrastructure\Doctrine\InventoryDocumentRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final readonly class UpdDraftManager
{
    public function __construct(
        private EntityManagerInterface $em,
        private UpdImportManager $imports,
        private InventoryDocumentManager $documents,
        private InventoryDocumentPostingManager $posting,
        private InventoryDocumentRepository $documentRepository,
        private UpdDraftAssignmentResolver $assignmentResolver,
    ) {
    }

    public function create(string $fileId, User $actor): UpdDraftResource
    {
        $preview = $this->imports->preview($fileId, $actor);
        $draft = new UpdReceiptDraft($fileId, $preview->fileHash, $actor->getId()->toRfc4122());
        $this->em->persist($draft);
        $this->em->flush();
        return new UpdDraftResource($draft->getId(), $fileId, $preview->fileHash, get_object_vars($preview), [], []);
    }

    public function get(string $id, User $actor): UpdDraftResource
    {
        $draft = $this->find($id, $actor);
        $preview = $this->imports->preview($draft->getFileId(), $actor);
        $this->verifyHash($draft, $preview->fileHash);
        return new UpdDraftResource($draft->getId(), $draft->getFileId(), $draft->getFileHash(), get_object_vars($preview), $draft->getAssignments(), $draft->getDocumentIds());
    }

    /** @param array<string, mixed> $assignments */
    public function save(string $id, array $assignments, User $actor): UpdDraftResource
    {
        $draft = $this->find($id, $actor);
        if ($draft->getDocumentIds() !== []) {
            throw new InventoryException('Проведённый импорт изменить нельзя.', Response::HTTP_CONFLICT, 'inventory_upd_draft_posted');
        }
        $preview = $this->imports->preview($draft->getFileId(), $actor);
        $this->verifyHash($draft, $preview->fileHash);
        $numbers = array_column($preview->lines, 'sourceLineNumber');
        $normalized = [];
        foreach ($assignments as $number => $item) {
            if (!in_array((string) $number, $numbers, true) || !is_array($item)) {
                throw new InventoryException('Строка УПД не найдена.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_upd_line_invalid');
            }
            $entry = ['contractId' => null, 'warehouseId' => null, 'zoneId' => null, 'estimatePositionId' => null, 'metricId' => null];
            foreach (['contractId', 'warehouseId', 'zoneId', 'estimatePositionId', 'metricId'] as $field) {
                $value = $item[$field] ?? null;
                if ($value !== null && (!is_string($value) || trim($value) === '')) {
                    throw new InventoryException('Некорректное назначение строки УПД.', Response::HTTP_UNPROCESSABLE_ENTITY, 'inventory_upd_assignment_invalid');
                }
                $entry[$field] = $value;
            }
            $normalized[(string) $number] = $entry;
        }
        return $this->em->wrapInTransaction(function () use ($draft, $normalized, $preview): UpdDraftResource {
            $this->em->refresh($draft, LockMode::PESSIMISTIC_WRITE);
            if ($draft->getDocumentIds() !== []) {
                throw new InventoryException('Проведённый импорт изменить нельзя.', Response::HTTP_CONFLICT, 'inventory_upd_draft_posted');
            }
            $draft->setAssignments($normalized);
            $this->em->flush();
            return new UpdDraftResource($draft->getId(), $draft->getFileId(), $draft->getFileHash(), get_object_vars($preview), $normalized, []);
        });
    }

    public function post(string $id, User $actor): UpdDraftResource
    {
        $draft = $this->find($id, $actor);
        $preview = $this->imports->preview($draft->getFileId(), $actor);
        $this->verifyHash($draft, $preview->fileHash);
        if ($draft->getDocumentIds() !== []) {
            return new UpdDraftResource($id, $draft->getFileId(), $draft->getFileHash(), get_object_vars($preview), $draft->getAssignments(), $draft->getDocumentIds());
        }
        ['groups' => $groups, 'contracts' => $contracts] = $this->assignmentResolver->resolve($preview->lines, $draft->getAssignments());
        return $this->em->wrapInTransaction(function () use ($draft, $actor, $preview, $groups, $contracts): UpdDraftResource {
            $this->em->refresh($draft, LockMode::PESSIMISTIC_WRITE);
            if ($draft->getDocumentIds() !== []) {
                return new UpdDraftResource($draft->getId(), $draft->getFileId(), $draft->getFileHash(), get_object_vars($preview), $draft->getAssignments(), $draft->getDocumentIds());
            }
            $contractIds = [];
            foreach ($contracts as [$contract]) {
                $contractIds[$contract->getId()->toRfc4122()] = true;
            }
            ksort($contractIds);
            foreach (array_keys($contractIds) as $contractId) {
                $this->documentRepository->lockRequestKey('inventory-upd-contract:'.$contractId);
                if ($this->documentRepository->findImportedSource($contractId, $preview->number, $preview->externalId) !== null) {
                    throw new InventoryException('УПД уже импортирован по одному из выбранных договоров.', Response::HTTP_CONFLICT, 'inventory_upd_already_imported');
                }
            }
            $ids = [];
            foreach ($groups as $warehouseId => $lines) {
                [, $version] = $contracts[$warehouseId];
                $key = 'upd-draft-'.$draft->getId().'-'.$warehouseId;
                $document = $this->documents->create(new InventoryDocumentRequest((string) $warehouseId, $preview->number, $preview->date, $draft->getFileId(), $key, $version->getId()->toRfc4122()), $actor);
                $document->setImportSource($preview->externalId, $preview->number, $preview->fileHash, hash('sha256', $key));
                foreach ($lines as $index => [$source, $unit, $zone, $position]) {
                    $line = new InventoryDocumentLine($document, $index + 1, null, $source['quantity'], $unit, $source['title']);
                    $line->setZone($zone);
                    $line->setEstimatePosition($position);
                    $line->setSourceData($source['sourceLineNumber'], $source['title'], $source['sourceUnit'], $source['quantity'], $source['price'], $source['vat']);
                    $this->em->persist($line);
                }
                $this->em->flush();
                $this->posting->post($document, $actor);
                $ids[] = (string) $document->getId();
            }
            $draft->setDocumentIds($ids);
            $this->em->flush();
            return new UpdDraftResource($draft->getId(), $draft->getFileId(), $draft->getFileHash(), get_object_vars($preview), $draft->getAssignments(), $ids);
        });
    }

    private function find(string $id, User $actor): UpdReceiptDraft
    {
        $draft = Uuid::isValid($id) ? $this->em->find(UpdReceiptDraft::class, Uuid::fromString($id)) : null;
        if ($draft === null) {
            throw new InventoryException('Черновик импорта не найден.', Response::HTTP_NOT_FOUND, 'inventory_upd_draft_not_found');
        }
        if ($draft->getCreatedById() !== $actor->getId()->toRfc4122() && !$actor->hasPermission('inventory.view')) {
            throw new InventoryException('Нет доступа к черновику.', Response::HTTP_FORBIDDEN, 'inventory_upd_draft_forbidden');
        }
        return $draft;
    }

    private function verifyHash(UpdReceiptDraft $draft, string $hash): void
    {
        if (!hash_equals($draft->getFileHash(), $hash)) {
            throw new InventoryException('Файл изменился после создания черновика.', Response::HTTP_CONFLICT, 'inventory_upd_file_changed');
        }
    }
}
