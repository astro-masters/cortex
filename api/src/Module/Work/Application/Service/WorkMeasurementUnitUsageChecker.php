<?php

declare(strict_types=1);

namespace Cortex\Module\Work\Application\Service;

use Cortex\Module\Catalog\Application\Contract\CatalogMeasurementUnitUsageCheckerInterface;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Work\Infrastructure\Doctrine\WorkItemRepository;

readonly class WorkMeasurementUnitUsageChecker implements CatalogMeasurementUnitUsageCheckerInterface
{
    public function __construct(private WorkItemRepository $works)
    {
    }

    public function isUsed(MeasurementUnit $entity): bool
    {
        return $this->works->isUsedByMetric($entity);
    }
}
