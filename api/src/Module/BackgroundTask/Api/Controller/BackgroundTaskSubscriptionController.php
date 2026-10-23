<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Api\Controller;

use Cortex\Module\BackgroundTask\Application\Exception\BackgroundTaskException;
use Cortex\Module\BackgroundTask\Application\Service\BackgroundTaskAccess;
use Cortex\Module\BackgroundTask\Domain\Entity\BackgroundTask;
use Cortex\Module\BackgroundTask\Infrastructure\Doctrine\BackgroundTaskRepository;
use Cortex\Module\BackgroundTask\Infrastructure\Mercure\TaskRealtimePublisher;
use Cortex\Module\Identity\Domain\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mercure\Authorization;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

final class BackgroundTaskSubscriptionController extends AbstractController
{
    #[Route(
        '/background-tasks/{id}/subscription',
        name: 'BackgroundTask.Subscription',
        requirements: ['id' => '[0-9a-fA-F-]{36}'],
        methods: ['POST']
    )]
    public function __invoke(
        string $id,
        Request $request,
        BackgroundTaskRepository $tasks,
        BackgroundTaskAccess $access,
        TaskRealtimePublisher $realtime,
        Authorization $authorization,
        HubInterface $hub,
    ): JsonResponse {
        $user = $this->getUser();
        $task = Uuid::isValid($id) ? $tasks->find(Uuid::fromString($id)) : null;
        if (!$user instanceof User || !$task instanceof BackgroundTask || !$access->canView($user, $task)) {
            throw new BackgroundTaskException('Фоновая задача не найдена.', Response::HTTP_NOT_FOUND, 'background_task_not_found');
        }

        $topic = $realtime->topic($task);
        $authorization->setCookie($request, $topic);

        $response = $this->json([
            'hub' => $hub->getPublicUrl(),
            'topic' => $topic,
        ]);

        // Удаляем cookie прежнего домена Mercure, чтобы она не перекрывала новый токен.
        $response->headers->clearCookie($hub->getCookieName(), '/.well-known/mercure', '.astromasters.ru', true);

        return $response;
    }
}
