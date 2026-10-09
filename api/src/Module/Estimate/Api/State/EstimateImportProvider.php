<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Estimate\Api\Resource\EstimateImportResource;
use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Cortex\Module\Estimate\Application\Service\EstimateImportResourceFactory;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRepository;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProviderInterface<EstimateImportResource> */
readonly class EstimateImportProvider implements ProviderInterface
{
    public function __construct(
        private EstimateImportRepository $imports,
        private EstimateImportResourceFactory $resources
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): EstimateImportResource
    {
        $id = $uriVariables['id'] ?? null;
        $import = is_string($id) ? $this->imports->findById($id) : null;
        if ($import === null) {
            throw new EstimateException('Импорт сметы не найден.', Response::HTTP_NOT_FOUND, 'estimate_import_not_found');
        }

        return $this->resources->create($import);
    }
}
