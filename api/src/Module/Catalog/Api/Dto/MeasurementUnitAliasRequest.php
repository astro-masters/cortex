<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class MeasurementUnitAliasRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Укажите обозначение единицы.')]
        #[Assert\Length(max: 100)]
        public string $alias = '',
    ) {
    }
}
