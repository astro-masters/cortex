<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class AssignRolesRequest
{
    /** @param list<string> $roles */
    public function __construct(
        #[Assert\All([new Assert\Type('string')])]
        #[Assert\Count(min: 1, minMessage: 'Выберите хотя бы одну роль.')]
        public array $roles,
    ) {
    }
}
