<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Put;
use Cortex\Module\Project\Api\Dto\CustomerProfileRequest;
use Cortex\Module\Project\Api\State\CustomerProfileProcessor;
use Cortex\Module\Project\Api\State\CustomerProfileProvider;

#[ApiResource(operations: [
    new Get(uriTemplate: '/customers/{id}/profile', security: "is_granted('project.view')", provider: CustomerProfileProvider::class),
    new Put(uriTemplate: '/customers/{id}/profile', security: "is_granted('project.update')", input: CustomerProfileRequest::class, read: false, processor: CustomerProfileProcessor::class),
])]
final readonly class CustomerProfileResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $title,
        public ?string $inn,
        public ?string $kpp,
        public ?string $ogrn,
        public ?string $legalAddress,
        public ?string $contactName,
        public ?string $phone,
        public ?string $email,
    ) {
    }
}
