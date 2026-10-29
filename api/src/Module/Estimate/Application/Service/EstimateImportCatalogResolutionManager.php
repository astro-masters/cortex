<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Application\Service;

use Cortex\Module\Estimate\Api\Dto\EstimateImportCatalogResolutionRequest;
use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Cortex\Module\Estimate\Domain\Entity\EstimateImport;
use Cortex\Module\Estimate\Domain\Entity\EstimateImportRow;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportRowType;
use Cortex\Module\Estimate\Domain\Enum\EstimateImportState;
use Cortex\Module\Estimate\Infrastructure\Doctrine\EstimateImportRowRepository;
use Symfony\Component\HttpFoundation\Response;

final readonly class EstimateImportCatalogResolutionManager
{
    public function __construct(
        private EstimateImportRowRepository $rows,
        private EstimateImportPreviewNormalizer $normalizer,
    ) {
    }

    public function resolve(EstimateImport $import, EstimateImportCatalogResolutionRequest $request): void
    {
        if ($import->getState() !== EstimateImportState::PreviewReady) {
            throw new EstimateException('Разрешать сопоставление можно только в предпросмотре.', Response::HTTP_CONFLICT, 'estimate_import_not_preview_ready');
        }
        $row = $this->rows->findByIdForImport($request->rowId, $import);
        if (!$row instanceof EstimateImportRow || $row->getType() !== EstimateImportRowType::Material) {
            throw new EstimateException('Строка товара в этом импорте не найдена.', Response::HTTP_NOT_FOUND, 'estimate_import_row_not_found');
        }
        if ($request->decision !== null) {
            throw new EstimateException('Сопоставление материала сметы с каталогом больше не требуется.', Response::HTTP_CONFLICT, 'estimate_catalog_resolution_not_required');
        }

        $this->normalizer->refresh($import);
    }
}
