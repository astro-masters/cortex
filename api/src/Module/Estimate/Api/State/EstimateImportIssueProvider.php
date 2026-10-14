<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Estimate\Api\Resource\EstimateImportIssueResource;
use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportIssueRepository;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRepository;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProviderInterface<EstimateImportIssueResource> */
final readonly class EstimateImportIssueProvider implements ProviderInterface
{
    public function __construct(
        private EstimateImportRepository $imports,
        private EstimateImportIssueRepository $issues,
    ) {
    }

    /** @return list<EstimateImportIssueResource> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $id = $uriVariables['importId'] ?? null;
        $import = is_string($id) ? $this->imports->findById($id) : null;
        if ($import === null) {
            throw new EstimateException('Импорт сметы не найден.', Response::HTTP_NOT_FOUND, 'estimate_import_not_found');
        }

        return array_map(static fn ($issue): EstimateImportIssueResource => new EstimateImportIssueResource(
            $issue->getId(),
            $issue->getExcelRow(),
            $issue->getColumnName(),
            $issue->getSeverity()->value,
            $issue->getCode(),
            $issue->getParameters(),
        ), $this->issues->findForImport($import));
    }
}
