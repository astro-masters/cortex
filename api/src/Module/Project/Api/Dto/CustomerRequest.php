<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CustomerRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Укажите название заказчика.')]
        #[Assert\Length(max: 255, maxMessage: 'Название заказчика не должно быть длиннее 255 символов.')]
        public string $title,
    ) {
    }
}
