<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Estimate\Api\Resource\EstimateImportRowResource;
use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRepository;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRowRepository;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProviderInterface<EstimateImportRowResource> */
readonly class EstimateImportRowProvider implements ProviderInterface
{
    public function __construct(
        private EstimateImportRepository $imports,
        private EstimateImportRowRepository $rows
    ) {
    }

    /** @return list<EstimateImportRowResource> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $id = $uriVariables['importId'] ?? null;
        $import = is_string($id) ? $this->imports->findById($id) : null;
        if ($import === null) {
            throw new EstimateException('Импорт сметы не найден.', Response::HTTP_NOT_FOUND, 'estimate_import_not_found');
        }

        return array_map(static fn($row): EstimateImportRowResource => new EstimateImportRowResource(
            $row->getId(),
            $row->getParent()?->getId(),
            $row->getExcelRow(),
            $row->getSortOrder(),
            $row->getType()->value,
            $row->getExternalCode(),
            $row->getName(),
            $row->getUnit(),
            $row->getQuantity(),
            $row->getMaterialTotal(),
            $row->getWorkTotal(),
            $row->getTotal(),
            $row->getMaterialUnitPrice(),
            $row->getWorkUnitPrice(),
            $row->getExecutionUnitPrice(),
            $row->getAuxiliaryMaterialsUnitPrice(),
            $row->getNote(),
            $row->getAccountMethod(),
            $row->isNominalMaterial(),
            $row->getMetricRate(),
            $row->getResolvedMetricId(),
            $row->getCatalogProductId(),
            $row->getCatalogProductStatus(),
            $row->getCatalogProductReason(),
            $row->getCatalogMetricRate(),
            $row->getCatalogRateDecision(),
            $row->getCatalogTargetMetricRate(),
        ), $this->rows->findForImport($import));
    }
}
