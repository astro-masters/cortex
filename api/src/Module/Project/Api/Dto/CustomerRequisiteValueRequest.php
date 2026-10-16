<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CustomerRequisiteValueRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Укажите значение реквизита.')]
        #[Assert\Length(max: 1000, maxMessage: 'Значение реквизита не должно быть длиннее 1000 символов.')]
        public string $value,
    ) {
    }
}
