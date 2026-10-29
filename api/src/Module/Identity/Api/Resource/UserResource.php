<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Delete;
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
            name: 'Identity.User.Collection',
            provider: UserProvider::class,
            parameters: [
                'query' => new QueryParameter(description: 'Поиск по ФИО, email или телефону'),
                'role' => new QueryParameter(description: 'Фильтр по коду роли'),
                'status' => new QueryParameter(description: 'Фильтр по статусу пользователя'),
                'deletable' => new QueryParameter(description: 'Показывать soft-deleted записи', schema: ['type' => 'boolean']),
                'perPage' => new QueryParameter(description: 'Устаревший аналог itemsPerPage'),
            ],
        ),
        new Get(
            uriTemplate: '/users/{id}',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            security: "is_granted('user.view')",
            name: 'Identity.User.Detail',
            provider: UserProvider::class,
        ),
        new Post(
            uriTemplate: '/users',
            status: 201,
            security: "is_granted('user.create')",
            input: CreateUserRequest::class,
            name: 'Identity.User.Create',
            processor: UserProcessor::class,
        ),
        new Delete(uriTemplate: '/users/{id}', requirements: ['id' => '[0-9a-fA-F-]{36}'], security: "is_granted('user.block')", read: false, name: 'Identity.User.Delete', processor: UserProcessor::class),
        new Patch(
            uriTemplate: '/users/{id}',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            security: "is_granted('user.update')",
            input: UpdateUserRequest::class,
            read: false,
            name: 'Identity.User.Update',
            processor: UserProcessor::class,
        ),
        new Put(
            uriTemplate: '/users/{id}/roles',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            security: "is_granted('user.assign_roles')",
            input: AssignRolesRequest::class,
            read: false,
            name: 'Identity.User.AssignRoles',
            processor: UserProcessor::class,
        ),
        new Post(
            uriTemplate: '/users/{id}/block',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            status: 200,
            security: "is_granted('user.block')",
            input: false,
            read: false,
            name: 'Identity.User.Block',
            processor: UserProcessor::class,
        ),
        new Post(
            uriTemplate: '/users/{id}/unblock',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            status: 200,
            security: "is_granted('user.block')",
            input: false,
            read: false,
            name: 'Identity.User.Unblock',
            processor: UserProcessor::class,
        ),
        new Post(
            uriTemplate: '/users/{id}/restore',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            status: 200,
            security: "is_granted('user.block')",
            input: false,
            read: false,
            name: 'Identity.User.Restore',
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
        public ?string $deletedAt,
        public array $roles,
        public array $permissions,
        public ?string $lastLoginAt,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
