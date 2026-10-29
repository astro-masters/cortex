<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class UpdateUserRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Email не может быть пустым.', allowNull: true)]
        #[Assert\Length(max: 254, maxMessage: 'Email не должен быть длиннее 254 символов.')]
        public ?string $email = null,
        #[Assert\NotBlank(message: 'Телефон не может быть пустым.', allowNull: true)]
        #[Assert\Length(max: 32, maxMessage: 'Телефон указан в некорректном формате.')]
        public ?string $phone = null,
        #[Assert\NotBlank(message: 'ФИО не может быть пустым.', allowNull: true)]
        #[Assert\Length(max: 255, maxMessage: 'ФИО не должно быть длиннее 255 символов.')]
        public ?string $fio = null,
        #[Assert\NotBlank(message: 'Должность не может быть пустой.', allowNull: true)]
        #[Assert\Length(max: 255, maxMessage: 'Должность не должна быть длиннее 255 символов.')]
        public ?string $workPosition = null,
        /** @var list<string>|null */
        #[Assert\All([new Assert\Type('string')])]
        #[Assert\Count(min: 1, minMessage: 'Выберите хотя бы одну роль.')]
        public ?array $roles = null,
    ) {
    }
}
