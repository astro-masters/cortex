<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class RequestPasswordResetRequest
{
    public function __construct(
        #[Assert\Choice(choices: ['email', 'phone'], message: 'Выберите email или телефон.')]
        public string $method,
        #[Assert\NotBlank(message: 'Укажите email или телефон.')]
        public string $contact,
    ) {
    }
}
