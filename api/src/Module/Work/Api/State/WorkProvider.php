<?php

declare(strict_types=1);

namespace Cortex\Module\Work\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Work\Api\Resource\WorkResource;
use Cortex\Module\Work\Infrastructure\Doctrine\WorkReadRepository;
use Symfony\Component\HttpFoundation\RequestStack;

/** @implements ProviderInterface<WorkResource> */
final readonly class WorkProvider implements ProviderInterface
{
    public function __construct(private WorkReadRepository $works, private RequestStack $requests)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof GetCollection) {
            $request = $this->requests->getCurrentRequest();
            $versionId = $request?->query->get('estimateVersionId');
            $page = filter_var($request?->query->get('page', '1'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ? : 1;
            $size = filter_var($request?->query->get('itemsPerPage', '30'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]) ? : 30;
            if ($versionId !== null && !preg_match('/^[0-9a-fA-F-]{36}$/', $versionId)) {
                return new WorkPaginator([], $page, $size, 0);
            }
            $total = $this->works->count($versionId);
            $items = array_map($this::resource(...), $this->works->findPage($page, $size, $versionId));

            return new WorkPaginator($items, $page, $size, $total);
        }
        $id = $uriVariables['id'] ?? null;
        $row = is_string($id) ? $this->works->findById($id) : null;

        return $row === null ? null : $this->resource($row);
    }

    /** @param array<string, mixed> $row */
    private function resource(array $row): WorkResource
    {
        return new WorkResource(
            (string)$row['id'],
            (string)$row['title'],
            (string)$row['metric_id'],
            (string)$row['metric_title'],
            (string)$row['planned_quantity'],
            (string)$row['execution_unit_price'],
            (string)$row['auxiliary_materials_unit_price'],
            (string)$row['status'],
            (string)$row['created_at'],
            (string)$row['updated_at'],
            (string)$row['user_created_id'],
            (string)$row['estimate_position_id'],
            (string)$row['estimate_version_id'],
            (int)$row['estimate_version_number'],
            (string)$row['external_code'],
            $row['note'] === null ? null : (string)$row['note'],
        );
    }
}
