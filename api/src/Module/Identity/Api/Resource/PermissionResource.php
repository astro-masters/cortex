<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use Cortex\Module\Identity\Api\State\PermissionProvider;

#[ApiResource(
    shortName: 'Permission',
    operations: [
        new GetCollection(
            uriTemplate: '/permissions',
            paginationEnabled: false,
            security: "is_granted('role.view')",
            name: 'Identity.Permission.Collection',
            provider: PermissionProvider::class,
        ),
        new Get(
            uriTemplate: '/permissions/{code}',
            security: "is_granted('role.view')",
            name: 'Identity.Permission.Detail',
            provider: PermissionProvider::class,
        ),
    ],
)]
final readonly class PermissionResource
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $code,
        public string $name,
        public string $module,
    ) {
    }
}
