<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use ApiPlatform\Metadata\QueryParameter;
use Cortex\Module\Identity\Api\Dto\AssignRolesRequest;
use Cortex\Module\Identity\Api\Dto\CreateUserRequest;
use Cortex\Module\Identity\Api\Dto\UpdateUserRequest;
use Cortex\Module\Identity\Api\State\UserProcessor;
use Cortex\Module\Identity\Api\State\UserProvider;

#[ApiResource(
    shortName: 'User',
    operations: [
        new GetCollection(
            uriTemplate: '/users',
            paginationItemsPerPage: 32,
            paginationMaximumItemsPerPage: 200,
            paginationClientItemsPerPage: true,
            security: "is_granted('user.view')",
            provider: UserProvider::class,
            parameters: [
                'query' => new QueryParameter(description: 'Поиск по ФИО, email или телефону'),
                'perPage' => new QueryParameter(description: 'Устаревший аналог itemsPerPage'),
            ],
        ),
        new Get(
            uriTemplate: '/users/{id}',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            security: "is_granted('user.view')",
            provider: UserProvider::class,
        ),
        new Post(
            uriTemplate: '/users',
            status: 201,
            security: "is_granted('user.create')",
            input: CreateUserRequest::class,
            name: 'user_create',
            processor: UserProcessor::class,
        ),
        new Patch(
            uriTemplate: '/users/{id}',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            security: "is_granted('user.update')",
            input: UpdateUserRequest::class,
            read: false,
            name: 'user_update',
            processor: UserProcessor::class,
        ),
        new Put(
            uriTemplate: '/users/{id}/roles',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            security: "is_granted('user.assign_roles')",
            input: AssignRolesRequest::class,
            read: false,
            name: 'user_assign_roles',
            processor: UserProcessor::class,
        ),
        new Post(
            uriTemplate: '/users/{id}/block',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            status: 200,
            security: "is_granted('user.block')",
            input: false,
            read: false,
            name: 'user_block',
            processor: UserProcessor::class,
        ),
        new Post(
            uriTemplate: '/users/{id}/unblock',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            status: 200,
            security: "is_granted('user.block')",
            input: false,
            read: false,
            name: 'user_unblock',
            processor: UserProcessor::class,
        ),
    ],
)]
final readonly class UserResource
{
    /**
     * @param list<string> $roles
     * @param list<string> $permissions
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $email,
        public string $phone,
        public string $fio,
        public string $workPosition,
        public string $status,
        public array $roles,
        public array $permissions,
        public ?string $lastLoginAt,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
