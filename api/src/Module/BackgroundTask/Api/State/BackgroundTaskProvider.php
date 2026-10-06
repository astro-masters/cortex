<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Api\State;

use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Cortex\Module\BackgroundTask\Application\Service\BackgroundTaskAccess;
use Cortex\Module\BackgroundTask\Application\Service\BackgroundTaskResourceFactory;
use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\BackgroundTask\Infrastructure\Doctrine\BackgroundTaskRepository;
use Cortex\Module\Identity\Domain\Entity\User;
use Cortex\Module\Identity\Domain\Enum\PermissionCode;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Uid\Uuid;

/** @implements ProviderInterface<\Cortex\Module\BackgroundTask\Api\Resource\BackgroundTaskResource> */
final readonly class BackgroundTaskProvider implements ProviderInterface
{
    public function __construct(
        private BackgroundTaskRepository $tasks,
        private BackgroundTaskResourceFactory $resources,
        private BackgroundTaskAccess $access,
        private Security $security,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return null;
        }

        if ($operation instanceof GetCollection) {
            $viewAll = $user->hasPermission(PermissionCode::BackgroundTaskViewAll->value);

            return array_map($this->resources->create(...), $this->tasks->findRecentVisibleTo($user, $viewAll));
        }

        $id = $uriVariables['id'] ?? null;
        $task = is_string($id) && Uuid::isValid($id) ? $this->tasks->find(Uuid::fromString($id)) : null;

        return $task instanceof BackgroundTask && $this->access->canView($user, $task)
            ? $this->resources->create($task)
            : null;
    }
}
