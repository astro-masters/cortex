<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\Service;

use Cortex\Module\Estimate\Api\Resource\EstimateImportResource;
use Cortex\Module\Estimate\Domain\Entity\EstimateImport;

class EstimateImportResourceFactory
{
    public function create(EstimateImport $import): EstimateImportResource
    {
        return new EstimateImportResource(
            $import->getId()->toRfc4122(),
            $import->getState()->value,
            $import->getFileId()->toRfc4122(),
            $import->getEstimate()?->getId()->toRfc4122(),
            $import->getContract()?->getId()->toRfc4122() ?? $import->getEstimate()?->getContract()?->getId()->toRfc4122(),
            $import->getTaskId()->toRfc4122(),
            $import->getRowsCount(),
            $import->getErrorsCount(),
            $import->getWarningsCount()
        );
    }
}
