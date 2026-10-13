<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use Cortex\Module\Project\Api\Dto\CustomerRequisiteRequest;
use Cortex\Module\Project\Api\Dto\CustomerRequisiteValueRequest;
use Cortex\Module\Project\Api\State\CustomerRequisiteProcessor;
use Cortex\Module\Project\Api\State\CustomerRequisiteProvider;

#[ApiResource(shortName: 'CustomerRequisite', security: "is_granted('project.view')", operations: [
    new GetCollection(
        uriTemplate: '/customers/{customerId}/requisites',
        uriVariables: ['customerId'],
        paginationEnabled: false,
        security: "is_granted('project.view')",
        provider: CustomerRequisiteProvider::class
    ),
    new Post(
        uriTemplate: '/customers/{customerId}/requisites',
        uriVariables: ['customerId'],
        status: 201,
        security: "is_granted('project.update')",
        input: CustomerRequisiteRequest::class,
        processor: CustomerRequisiteProcessor::class
    ),
    new Put(
        uriTemplate: '/customers/{customerId}/requisites/{id}',
        uriVariables: ['customerId', 'id'],
        security: "is_granted('project.update')",
        input: CustomerRequisiteValueRequest::class,
        read: false,
        processor: CustomerRequisiteProcessor::class
    ),
    new Delete(
        uriTemplate: '/customers/{customerId}/requisites/{id}',
        uriVariables: ['customerId', 'id'],
        status: 204,
        security: "is_granted('project.update')",
        read: false,
        output: false,
        processor: CustomerRequisiteProcessor::class
    ),
])]
final readonly class CustomerRequisiteResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $customerId,
        public string $type,
        public string $value,
    ) {
    }
}
