<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ChangePasswordRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Укажите текущий пароль.')]
        public string $currentPassword,
        #[Assert\Length(min: 12, minMessage: 'Новый пароль должен содержать не менее 12 символов.')]
        public string $newPassword,
    ) {
    }
}
