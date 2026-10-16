<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Estimate\Api\Dto\EstimateImportCatalogResolutionRequest;
use Cortex\Module\Estimate\Api\Resource\EstimateImportResource;
use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Cortex\Module\Estimate\Application\Service\EstimateImportCatalogResolutionManager;
use Cortex\Module\Estimate\Application\Service\EstimateImportResourceFactory;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRepository;
use Cortex\Module\Identity\Domain\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object|null, EstimateImportResource> */
final readonly class EstimateImportCatalogResolutionProcessor implements ProcessorInterface
{
    public function __construct(
        private EstimateImportRepository $imports,
        private EstimateImportCatalogResolutionManager $resolutions,
        private EstimateImportResourceFactory $resources,
        private Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): EstimateImportResource
    {
        $actor = $this->security->getUser();
        if (!$actor instanceof User) {
            throw new EstimateException('Требуется авторизация для импорта сметы.', Response::HTTP_UNAUTHORIZED, 'unauthorized');
        }
        if (!$data instanceof EstimateImportCatalogResolutionRequest) {
            throw new \LogicException('Некорректные данные разрешения сопоставления каталога.');
        }
        $id = $uriVariables['importId'] ?? null;
        $import = is_string($id) ? $this->imports->findById($id) : null;
        if ($import === null) {
            throw new EstimateException('Импорт сметы не найден.', Response::HTTP_NOT_FOUND, 'estimate_import_not_found');
        }
        $this->resolutions->resolve($import, $data, $actor, $this->security->isGranted('catalog.update'));

        return $this->resources->create($import);
    }
}
