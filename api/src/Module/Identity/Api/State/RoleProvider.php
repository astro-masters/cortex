<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Identity\Api\Resource\RoleResource;
use Cortex\Module\Identity\Application\Service\RoleResourceFactory;
use Cortex\Module\Identity\Domain\Entity\Role;
use Cortex\Module\Identity\Infrastructure\Doctrine\RoleRepository;
use Symfony\Component\Uid\Uuid;

/** @implements ProviderInterface<RoleResource> */
final readonly class RoleProvider implements ProviderInterface
{
    public function __construct(
        private RoleRepository $roles,
        private RoleResourceFactory $resources,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof GetCollection) {
            return array_map($this->resources->create(...), $this->roles->findBy([], ['name' => 'ASC']));
        }

        $id = $uriVariables['id'] ?? null;
        $role = is_string($id) && Uuid::isValid($id) ? $this->roles->find(Uuid::fromString($id)) : null;

        return $role instanceof Role ? $this->resources->create($role) : null;
    }
}
