<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use Cortex\Module\Identity\Api\Dto\RoleRequest;
use Cortex\Module\Identity\Api\State\RoleProcessor;
use Cortex\Module\Identity\Api\State\RoleProvider;

#[ApiResource(
    shortName: 'Role',
    operations: [
        new GetCollection(
            uriTemplate: '/roles',
            paginationEnabled: false,
            security: "is_granted('role.view')",
            name: 'Identity.Role.Collection',
            provider: RoleProvider::class,
        ),
        new Get(
            uriTemplate: '/roles/{id}',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            security: "is_granted('role.view')",
            name: 'Identity.Role.Detail',
            provider: RoleProvider::class,
        ),
        new Post(
            uriTemplate: '/roles',
            status: 201,
            security: "is_granted('role.create')",
            input: RoleRequest::class,
            name: 'Identity.Role.Create',
            processor: RoleProcessor::class,
        ),
        new Patch(
            uriTemplate: '/roles/{id}',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            security: "is_granted('role.update')",
            input: RoleRequest::class,
            read: false,
            name: 'Identity.Role.Update',
            processor: RoleProcessor::class,
        ),
        new Delete(
            uriTemplate: '/roles/{id}',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            status: 204,
            security: "is_granted('role.delete')",
            input: false,
            output: false,
            read: false,
            name: 'Identity.Role.Delete',
            processor: RoleProcessor::class,
        ),
    ],
)]
final readonly class RoleResource
{
    /** @param list<string> $permissions */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $code,
        public string $name,
        public bool $system,
        public array $permissions,
    ) {
    }
}
