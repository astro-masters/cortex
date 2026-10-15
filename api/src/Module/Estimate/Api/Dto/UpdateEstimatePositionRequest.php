<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class UpdateEstimatePositionRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Название позиции не может быть пустым.')]
        #[Assert\Length(max: 2000, maxMessage: 'Название позиции не должно быть длиннее 2000 символов.')]
        public string $name,
        #[Assert\Length(max: 100, maxMessage: 'Единица измерения не должна быть длиннее 100 символов.')]
        public ?string $unit = null,
        #[Assert\Regex('/^\\d+(?:\\.\\d{1,4})?$/', message: 'Количество указано в некорректном формате.')]
        public ?string $quantity = null,
        #[Assert\Regex('/^\\d+(?:\\.\\d{1,2})?$/', message: 'Цена указана в некорректном формате.')]
        public ?string $materialUnitPrice = null,
        #[Assert\Regex('/^\\d+(?:\\.\\d{1,2})?$/', message: 'Цена указана в некорректном формате.')]
        public ?string $workUnitPrice = null,
        public ?string $note = null,
    ) {
    }
}
