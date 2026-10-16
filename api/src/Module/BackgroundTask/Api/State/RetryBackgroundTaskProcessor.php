<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Cortex\Module\BackgroundTask\Api\Resource\BackgroundTaskResource;
use Cortex\Module\BackgroundTask\Application\Exception\BackgroundTaskException;
use Cortex\Module\BackgroundTask\Application\Service\BackgroundTaskAccess;
use Cortex\Module\BackgroundTask\Application\Service\BackgroundTaskResourceFactory;
use Cortex\Module\BackgroundTask\Application\Service\RetryBackgroundTaskService;
use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\BackgroundTask\Infrastructure\Doctrine\BackgroundTaskRepository;
use Cortex\Module\Identity\Domain\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

/** @implements ProcessorInterface<object|null, BackgroundTaskResource> */
final readonly class RetryBackgroundTaskProcessor implements ProcessorInterface
{
    public function __construct(
        private BackgroundTaskRepository $tasks,
        private RetryBackgroundTaskService $retry,
        private BackgroundTaskResourceFactory $resources,
        private BackgroundTaskAccess $access,
        private Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): BackgroundTaskResource
    {
        $id = $uriVariables['id'] ?? null;
        $task = is_string($id) && Uuid::isValid($id) ? $this->tasks->find(Uuid::fromString($id)) : null;
        if (!$task instanceof BackgroundTask) {
            throw new BackgroundTaskException('Фоновая задача не найдена.', Response::HTTP_NOT_FOUND, 'background_task_not_found');
        }
        $user = $this->security->getUser();
        if (!$user instanceof User || !$this->access->canView($user, $task)) {
            throw new BackgroundTaskException('Фоновая задача не найдена.', Response::HTTP_NOT_FOUND, 'background_task_not_found');
        }

        $this->retry->retry($task);

        return $this->resources->create($task);
    }
}
