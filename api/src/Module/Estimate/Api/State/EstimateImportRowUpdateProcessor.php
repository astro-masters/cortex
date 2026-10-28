<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Estimate\Api\Dto\UpdateEstimateImportRowRequest;
use Cortex\Module\Estimate\Api\Resource\EstimateImportResource;
use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Cortex\Module\Estimate\Application\Service\EstimateImportResourceFactory;
use Cortex\Module\Estimate\Application\Service\EstimateImportRowEditor;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRepository;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object, EstimateImportResource> */
final readonly class EstimateImportRowUpdateProcessor implements ProcessorInterface
{
    public function __construct(
        private EstimateImportRepository $imports,
        private EstimateImportRowEditor $editor,
        private EstimateImportResourceFactory $resources
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): EstimateImportResource
    {
        if (!$data instanceof UpdateEstimateImportRowRequest) {
            throw new \LogicException('Некорректные данные строки сметы.');
        }
        $id = $uriVariables['importId'] ?? null;
        $import = is_string($id) ? $this->imports->findById($id) : null;
        if ($import === null) {
            throw new EstimateException('Импорт сметы не найден.', Response::HTTP_NOT_FOUND, 'estimate_import_not_found');
        }
        $this->editor->update($import, (string)($uriVariables['rowId'] ?? ''), $data);

        return $this->resources->create($import);
    }
}
