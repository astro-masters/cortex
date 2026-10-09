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
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

readonly class EstimateImportManager
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private StoredFileService $files,
        private EstimateRepository $estimates,
        private BackgroundTaskManager $tasks
    ) {
    }

    public function create(string $fileId, ?string $estimateId, ?string $name, User $user): EstimateImport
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
        $estimate = $estimateId === null ? null : $this->estimates->findById($estimateId);
        if ($estimateId !== null && !$estimate instanceof Estimate) {
            throw new EstimateException('Смета не найдена.', Response::HTTP_NOT_FOUND, 'estimate_not_found');
        }
        if ($estimate === null && ($name === null || trim($name) === '')) {
            throw new EstimateException('Для новой сметы укажите название.', Response::HTTP_UNPROCESSABLE_ENTITY, 'estimate_import_name_required');
        }

        return $this->entityManager->wrapInTransaction(function () use ($file, $estimate, $name, $user): EstimateImport {
            $import = new EstimateImport($estimate, $file->getId(), $file->getChecksumSha256(), $name === null ? null : trim($name), $user);
            $this->entityManager->persist($import);
            $task = $this->tasks->create('estimate.import', ConfirmationMode::Required, $user, 'estimate_import', $import->getId());
            $import->assignTask($task->getId());
            $this->tasks->enqueue($task, new ParseEstimateFile($task->getId()->toRfc4122(), Uuid::v7()->toRfc4122(), $import->getId()->toRfc4122()));
            $this->entityManager->flush();

            return $import;
        });
    }
}
