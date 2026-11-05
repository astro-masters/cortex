<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\Metadata\Put;
use Cortex\Module\Project\Api\Dto\ContractRequest;
use Cortex\Module\Project\Api\Dto\ContractStatusRequest;
use Cortex\Module\Project\Api\State\ContractProcessor;
use Cortex\Module\Project\Api\State\ContractProvider;

#[ApiResource(shortName: 'Contract', operations: [
    new GetCollection(
        uriTemplate: '/contracts',
        security: "is_granted('project.view')",
        provider: ContractProvider::class,
        parameters: [
            'itemsPerPage' => new QueryParameter(description: 'Количество элементов на странице, от 1 до 100'),
            'query' => new QueryParameter(description: 'Поиск по номеру, адресу и заказчику'),
        ],
    ),
    new Get(
        uriTemplate: '/contracts/{id}',
        security: "is_granted('project.view')",
        provider: ContractProvider::class,
    ),
    new Post(
        uriTemplate: '/contracts',
        status: 201,
        security: "is_granted('project.create')",
        input: ContractRequest::class,
        processor: ContractProcessor::class,
    ),
    new Put(
        uriTemplate: '/contracts/{id}',
        security: "is_granted('project.update')",
        input: ContractRequest::class,
        read: false,
        processor: ContractProcessor::class,
    ),
    new Patch(
        uriTemplate: '/contracts/{id}/status',
        security: "is_granted('project.update')",
        input: ContractStatusRequest::class,
        read: false,
        processor: ContractProcessor::class,
    ),
    new Delete(
        uriTemplate: '/contracts/{id}',
        status: 204,
        security: "is_granted('project.delete')",
        read: false,
        output: false,
        processor: ContractProcessor::class,
    ),
])]
final readonly class ContractResource
{
    public function __construct(
        #[ApiProperty(identifier: true)] public string $id,
        public string $number,
        public string $customerId,
        public string $customerTitle,
        public string $address,
        public ?string $latitude,
        public ?string $longitude,
        public string $responsibleId,
        public string $responsibleName,
        public string $createdAt,
        public string $updatedAt,
        public string $userCreatedId,
        public string $userUpdatedId,
        public ?string $description,
        public string $status,
        public ?string $completedAt,
    ) {
    }
}
