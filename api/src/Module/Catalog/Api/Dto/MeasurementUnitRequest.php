<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class MeasurementUnitRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Укажите внутренний код единицы.')]
        #[Assert\Length(max: 64)]
        public string $code = '',
        #[Assert\NotBlank(message: 'Укажите название единицы.')]
        #[Assert\Length(max: 100)]
        public string $title = '',
    ) {
    }
}
