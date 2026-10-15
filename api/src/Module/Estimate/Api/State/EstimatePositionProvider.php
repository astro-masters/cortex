<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Estimate\Api\Resource\EstimatePositionResource;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimatePositionRepository;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateVersionRepository;
use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProviderInterface<EstimatePositionResource> */
final readonly class EstimatePositionProvider implements ProviderInterface
{
    public function __construct(
        private EstimateVersionRepository $versions,
        private EstimatePositionRepository $positions,
    ) {
    }

    /** @return list<EstimatePositionResource> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $id = $uriVariables['versionId'] ?? null;
        $version = is_string($id) ? $this->versions->findById($id) : null;
        if ($version === null) {
            throw new EstimateException('Версия сметы не найдена.', Response::HTTP_NOT_FOUND, 'estimate_version_not_found');
        }

        return array_map(static fn($position): EstimatePositionResource => new EstimatePositionResource(
            $position->getId(),
            $version->getId()->toRfc4122(),
            $position->getParent()?->getId(),
            $position->getSortOrder(),
            $position->getType()->value,
            $position->getExternalCode(),
            $position->getName(),
            $position->getUnit(),
            $position->getQuantity(),
            $position->getMaterialTotal(),
            $position->getWorkTotal(),
            $position->getTotal(),
            $position->getMaterialUnitPrice(),
            $position->getWorkUnitPrice(),
            $position->getNote(),
        ), $this->positions->findForVersion($version));
    }
}
