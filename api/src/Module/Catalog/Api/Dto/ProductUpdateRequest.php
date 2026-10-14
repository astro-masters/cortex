<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ProductUpdateRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Укажите название товара.')]
        #[Assert\Length(max: 2000)]
        public string $title = '',
        #[Assert\NotBlank(message: 'Укажите норму расхода.')]
        #[Assert\Regex('/^(?:0|[1-9][0-9]{0,11})(?:\.[0-9]{1,6})?$/', message: 'Норма должна быть неотрицательным числом с точностью до 6 знаков.')]
        public string $metricRate = '',
    ) {
    }
}
