<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Estimate\Api\Dto\CreateEstimateImportRequest;
use Cortex\Module\Estimate\Api\Resource\EstimateImportResource;
use Cortex\Module\Estimate\Application\Service\EstimateImportManager;
use Cortex\Module\Estimate\Application\Service\EstimateImportPreviewNormalizer;
use Cortex\Module\Estimate\Application\Service\EstimateImportPublicationService;
use Cortex\Module\Estimate\Application\Service\EstimateImportResourceFactory;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRepository;
use Cortex\Module\Identity\Domain\Entity\User;
use LogicException;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/** @implements ProcessorInterface<object|null, EstimateImportResource> */
readonly class EstimateImportProcessor implements ProcessorInterface
{
    public function __construct(
        private EstimateImportManager $imports,
        private EstimateImportPreviewNormalizer $previewNormalizer,
        private EstimateImportPublicationService $publication,
        private EstimateImportRepository $repository,
        private EstimateImportResourceFactory $resources,
        private Security $security
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): EstimateImportResource
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedException('Требуется авторизация для импорта сметы.');
        }

        if ($operation->getName() === 'Estimate.ImportCreate') {
            if (!$data instanceof CreateEstimateImportRequest) {
                throw new LogicException('Некорректные данные создания импорта сметы.');
            }

            return $this->resources->create($this->imports->create($data->fileId, $data->estimateId, $data->name, $user, $data->contractId));
        }
        if ($operation->getName() === 'Estimate.ImportRefreshPreview') {
            $id = $uriVariables['id'] ?? null;
            $import = is_string($id) ? $this->repository->findById($id) : null;
            if ($import === null) throw new LogicException('Импорт сметы не найден.');
            $this->previewNormalizer->refresh($import);
            return $this->resources->create($import);
        }
        if ($operation->getName() === 'Estimate.ImportConfirm') {
            $id = $uriVariables['id'] ?? null;
            $import = is_string($id) ? $this->repository->findById($id) : null;
            if ($import === null) {
                throw new LogicException('Импорт сметы не найден.');
            }
            $this->publication->confirm($import);

            return $this->resources->create($import);
        }
        throw new LogicException('Операция импорта сметы не поддерживается.');
    }
}
