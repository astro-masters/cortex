<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Cortex\Module\Estimate\Application\Service\EstimateImportCleanup;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRepository;
use Symfony\Component\HttpFoundation\Response;

/** @implements ProcessorInterface<object|null, null> */
final readonly class EstimateImportDeleteProcessor implements ProcessorInterface
{
    public function __construct(private EstimateImportRepository $imports, private EstimateImportCleanup $cleanup) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
    {
        $id = $uriVariables['id'] ?? null;
        $import = is_string($id) ? $this->imports->findById($id) : null;
        if ($import === null) {
            throw new EstimateException('Импорт сметы не найден.', Response::HTTP_NOT_FOUND, 'estimate_import_not_found');
        }
        $this->cleanup->clear($import);

        return null;
    }
}
