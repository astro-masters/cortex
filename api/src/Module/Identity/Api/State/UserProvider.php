<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\Identity\Api\Resource\UserResource;
use Cortex\Module\Identity\Application\Service\UserResourceFactory;
use Cortex\Module\Identity\Infrastructure\Doctrine\UserRepository;
use Cortex\Shared\Api\State\ResourcePaginator;
use Symfony\Component\HttpFoundation\Request;

/** @implements ProviderInterface<UserResource> */
final readonly class UserProvider implements ProviderInterface
{
    public function __construct(
        private UserRepository $users,
        private UserResourceFactory $resources,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof GetCollection) {
            $request = $context['request'] ?? null;
            $page = $request instanceof Request ? max(1, $request->query->getInt('page', 1)) : 1;
            $itemsPerPage = $request instanceof Request
                ? $request->query->getInt('itemsPerPage', $request->query->getInt('perPage', 32))
                : 32;
            $itemsPerPage = min(200, max(1, $itemsPerPage));
            $query = $request instanceof Request ? trim((string)$request->query->get('query', '')) ? : null : null;

            return new ResourcePaginator(
                array_map($this->resources->create(...), $this->users->search($query, $page, $itemsPerPage)),
                $page,
                $itemsPerPage,
                $this->users->countSearch($query),
            );
        }

        $id = $uriVariables['id'] ?? null;
        if (!is_string($id)) {
            return null;
        }

        $user = $this->users->findById($id);

        return $user === null ? null : $this->resources->create($user);
    }
}
