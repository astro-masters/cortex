<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class CustomerProfileRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Укажите название заказчика.')]
        #[Assert\Length(max: 255)]
        public string $title,
        #[Assert\Length(max: 20)] public ?string $kpp = null,
        #[Assert\Length(max: 1000)] public ?string $legalAddress = null,
        #[Assert\Length(max: 255)] public ?string $contactName = null,
        #[Assert\Length(max: 32)] public ?string $phone = null,
        #[Assert\Email(message: 'Укажите корректную электронную почту.')]
        #[Assert\Length(max: 254)] public ?string $email = null,
        #[Assert\Length(max: 1000)] public ?string $inn = null,
        #[Assert\Length(max: 1000)] public ?string $ogrn = null,
    ) {
    }
}
