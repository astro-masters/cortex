<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ContractStatusRequest
{
    public function __construct(
        #[Assert\Choice(choices: ['active', 'completed'], message: 'Укажите допустимый статус проекта.')]
        public string $status,
    ) {
    }
}
