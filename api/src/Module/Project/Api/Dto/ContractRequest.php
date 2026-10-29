<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ContractRequest
{
    public function __construct(
        #[Assert\NotBlank(message: 'Укажите номер договора.')]
        #[Assert\Length(max: 255, maxMessage: 'Номер договора не должен быть длиннее 255 символов.')]
        public string $number,
        #[Assert\NotBlank(message: 'Укажите адрес договора.')]
        #[Assert\Length(max: 1000, maxMessage: 'Адрес не должен быть длиннее 1000 символов.')]
        public string $address,
        #[Assert\NotBlank(message: 'Укажите заказчика.')]
        #[Assert\Uuid(message: 'Укажите корректный идентификатор заказчика.')]
        public ?string $customerId = null,
        #[Assert\Regex(pattern: '/^-?\d{1,3}(?:\.\d{1,6})?$/', message: 'Широта должна быть десятичным числом.')]
        public ?string $latitude = null,
        #[Assert\Regex(pattern: '/^-?\d{1,3}(?:\.\d{1,6})?$/', message: 'Долгота должна быть десятичным числом.')]
        public ?string $longitude = null,
        #[Assert\Uuid(message: 'Укажите корректный идентификатор ответственного.')]
        public ?string $responsibleId = null,
        #[Assert\Length(max: 5000, maxMessage: 'Описание не должно быть длиннее 5000 символов.')]
        public ?string $description = null,
        /** @var array<array-key, mixed>|null */
        public ?array $warehouses = null,
    ) {
    }
}
