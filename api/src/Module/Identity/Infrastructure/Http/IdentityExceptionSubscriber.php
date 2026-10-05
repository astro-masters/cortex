<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Http;

use Cortex\Module\Identity\Application\Exception\IdentityException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class IdentityExceptionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => 'onException'];
    }

    public function onException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if (!$exception instanceof IdentityException) {
            return;
        }

        $event->setResponse(new JsonResponse([
            'type' => $exception->getType(),
            'status' => $exception->getStatus(),
            'detail' => $exception->getMessage(),
        ], $exception->getStatus()));
    }
}
