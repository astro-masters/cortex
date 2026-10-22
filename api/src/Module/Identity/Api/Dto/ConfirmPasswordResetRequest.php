<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ConfirmPasswordResetRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Укажите токен восстановления.')]
        public string $token,
        #[Assert\Length(min: 12, minMessage: 'Новый пароль должен содержать не менее 12 символов.')]
        public string $newPassword,
    ) {
    }
}
