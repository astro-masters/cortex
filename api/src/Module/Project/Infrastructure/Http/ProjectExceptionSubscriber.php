<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Infrastructure\Http;

use Cortex\Module\Project\Application\Exception\ProjectException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class ProjectExceptionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => 'onException'];
    }

    public function onException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if (!$exception instanceof ProjectException) {
            return;
        }

        $event->setResponse(new JsonResponse([
            'type' => $exception->getType(),
            'status' => $exception->getStatus(),
            'detail' => $exception->getMessage(),
        ], $exception->getStatus()));
    }
}
