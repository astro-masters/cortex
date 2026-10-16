<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class EstimateImportCatalogResolutionRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Укажите идентификатор строки предпросмотра.')]
        #[Assert\Regex('/^[1-9][0-9]{0,18}$/', message: 'Идентификатор строки должен быть положительным bigint.')]
        public string $rowId = '',
        #[Assert\Choice(choices: ['use_catalog_rate', 'update_catalog_rate'], message: 'Недопустимое решение по норме.')]
        public ?string $decision = null,
        public ?string $expectedProductId = null,
        public ?string $expectedMetricId = null,
        public ?string $expectedMetricRate = null,
    ) {
    }
}
