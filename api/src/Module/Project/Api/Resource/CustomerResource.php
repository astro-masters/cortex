<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\Metadata\Put;
use Cortex\Module\Project\Api\Dto\CustomerRequest;
use Cortex\Module\Project\Api\State\CustomerProcessor;
use Cortex\Module\Project\Api\State\CustomerProvider;

#[ApiResource(shortName: 'Customer', operations: [
    new GetCollection(
        uriTemplate: '/customers',
        security: "is_granted('project.view')",
        provider: CustomerProvider::class,
        parameters: ['itemsPerPage' => new QueryParameter(description: 'Количество элементов на странице, от 1 до 100')],
    ),
    new Get(uriTemplate: '/customers/{id}', security: "is_granted('project.view')", provider: CustomerProvider::class),
    new Post(
        uriTemplate: '/customers',
        status: 201,
        security: "is_granted('project.create')",
        input: CustomerRequest::class,
        processor: CustomerProcessor::class
    ),
    new Put(
        uriTemplate: '/customers/{id}',
        security: "is_granted('project.update')",
        input: CustomerRequest::class,
        read: false,
        processor: CustomerProcessor::class
    ),
    new Delete(
        uriTemplate: '/customers/{id}',
        status: 204,
        security: "is_granted('project.delete')",
        read: false,
        output: false,
        processor: CustomerProcessor::class
    ),
])]
final readonly class CustomerResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $title,
        public string $createdAt,
        public string $updatedAt,
        public string $userCreatedId,
        public string $userUpdatedId,
    ) {
    }
}
