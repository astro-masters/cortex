<?php

declare(strict_types=1);

namespace Cortex\Module\Inventory\Infrastructure\Http;

use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class InventoryExceptionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => 'onException'];
    }

    public function onException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if ($exception instanceof InventoryException) {
            $event->setResponse(
                new JsonResponse(['type' => $exception->getType(), 'status' => $exception->getStatus(), 'detail' => $exception->getMessage()],
                    $exception->getStatus())
            );
        }
    }
}
