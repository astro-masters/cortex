<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class RoleRequest
{
    /** @param list<string> $permissions */
    public function __construct(
        #[Assert\NotBlank(message: 'Укажите название роли.')]
        #[Assert\Length(max: 150, maxMessage: 'Название роли не должно быть длиннее 150 символов.')]
        public string $name,
        #[Assert\All([new Assert\Type('string')])]
        public array $permissions = [],
        public ?string $code = null,
    ) {
    }
}
