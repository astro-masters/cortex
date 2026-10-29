<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\Service;

use Cortex\Module\BackgroundTask\Application\Service\BackgroundTaskManager;
use Cortex\Module\BackgroundTask\Domain\Enum\ConfirmationMode;
use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Cortex\Module\Estimate\Application\Message\ParseEstimateFile;
use Cortex\Module\Estimate\Domain\Entity\Estimate;
use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateRepository;
use Cortex\Module\FileStorage\Application\Service\StoredFileService;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Project\Infrastructure\Doctrine\ContractRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\LockMode;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

readonly class EstimateImportManager
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private StoredFileService $files,
        private EstimateRepository $estimates,
        private BackgroundTaskManager $tasks,
        private ContractRepository $contracts,
    ) {
    }

    public function create(string $fileId, ?string $estimateId, ?string $name, User $user, ?string $contractId = null): EstimateImport
    {
        if (!Uuid::isValid($fileId)) {
            throw new EstimateException('Идентификатор файла сметы некорректен.', Response::HTTP_UNPROCESSABLE_ENTITY, 'estimate_import_file_id_invalid');
        }
        $file = $this->files->get(Uuid::fromString($fileId));
        if (strtolower(pathinfo($file->getOriginalName(), PATHINFO_EXTENSION)) !== 'xlsx') {
            throw new EstimateException(
                'Для импорта поддерживается только файл XLSX.', Response::HTTP_UNPROCESSABLE_ENTITY, 'estimate_import_file_type_invalid'
            );
        }
        $contract = $contractId === null ? null : $this->contracts->findActive($contractId);
        if ($contractId !== null && $contract === null) {
            throw new EstimateException('Договор не найден.', Response::HTTP_NOT_FOUND, 'contract_not_found');
        }
        $estimate = $estimateId === null ? null : $this->estimates->findById($estimateId);
        if ($estimateId !== null && !$estimate instanceof Estimate) {
            throw new EstimateException('Смета не найдена.', Response::HTTP_NOT_FOUND, 'estimate_not_found');
        }
        if ($estimate !== null && $contract !== null && $estimate->getContract() !== null && $estimate->getContract() !== $contract) {
            throw new EstimateException('Смета относится к другому договору.', Response::HTTP_UNPROCESSABLE_ENTITY, 'estimate_contract_mismatch');
        }
        $contract ??= $estimate?->getContract();
        if ($contract === null) {
            throw new EstimateException('Укажите договор сметы.', Response::HTTP_UNPROCESSABLE_ENTITY, 'estimate_contract_required');
        }
        if ($estimate === null) {
            $estimate = $this->estimates->findByContract($contract);
        }
        if ($estimate === null && ($name === null || trim($name) === '')) {
            throw new EstimateException('Для новой сметы укажите название.', Response::HTTP_UNPROCESSABLE_ENTITY, 'estimate_import_name_required');
        }

        return $this->entityManager->wrapInTransaction(function () use ($file, $estimate, $name, $user, $contract): EstimateImport {
            $this->entityManager->lock($file, LockMode::PESSIMISTIC_WRITE);
            $this->entityManager->refresh($file);
            $import = new EstimateImport($estimate, $file->getId(), $file->getChecksumSha256(), $name === null ? null : trim($name), $user, $contract);
            $this->entityManager->persist($import);
            $task = $this->tasks->create('estimate.import', ConfirmationMode::Required, $user, 'estimate_import', $import->getId());
            $import->assignTask($task->getId());
            $this->tasks->enqueue($task, new ParseEstimateFile($task->getId()->toRfc4122(), Uuid::v7()->toRfc4122(), $import->getId()->toRfc4122()));
            $this->entityManager->flush();

            return $import;
        });
    }
}
