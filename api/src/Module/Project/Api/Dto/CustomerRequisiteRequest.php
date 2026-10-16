<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CustomerRequisiteRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Укажите тип реквизита.')]
        #[Assert\Choice(choices: [
            'title',
            'inn',
            'ogrn',
            'bik',
            'bank',
            'settlement_account',
            'correspondent_account',
        ], message: 'Недопустимый тип реквизита.')]
        public string $type,
        #[Assert\NotBlank(message: 'Укажите значение реквизита.')]
        #[Assert\Length(max: 1000, maxMessage: 'Значение реквизита не должно быть длиннее 1000 символов.')]
        public string $value,
    ) {
    }
}
