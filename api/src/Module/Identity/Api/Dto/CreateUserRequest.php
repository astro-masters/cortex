<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CreateUserRequest
{
    /** @param list<string> $roles */
    public function __construct(
        #[Assert\NotBlank(message: 'Укажите email.')]
        #[Assert\Length(max: 254, maxMessage: 'Email не должен быть длиннее 254 символов.')]
        public string $email,
        #[Assert\NotBlank(message: 'Укажите телефон.')]
        #[Assert\Length(max: 32, maxMessage: 'Телефон указан в некорректном формате.')]
        public string $phone,
        #[Assert\NotBlank(message: 'Укажите ФИО.')]
        #[Assert\Length(max: 255, maxMessage: 'ФИО не должно быть длиннее 255 символов.')]
        public string $fio,
        #[Assert\NotBlank(message: 'Укажите должность.')]
        #[Assert\Length(max: 255, maxMessage: 'Должность не должна быть длиннее 255 символов.')]
        public string $workPosition,
        #[Assert\All([new Assert\Type('string')])]
        #[Assert\Count(min: 1, minMessage: 'Выберите хотя бы одну роль.')]
        public array $roles,
        #[Assert\Length(min: 12, minMessage: 'Пароль должен содержать не менее 12 символов.')]
        public ?string $password = null,
    ) {
    }
}
