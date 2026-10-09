<?php

declare(strict_types=1);

namespace Cortex\Module\Estimate\Infrastructure\Http;

use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class EstimateExceptionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => 'onKernelException'];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if (!$exception instanceof EstimateException) {
            return;
        }
        $event->setResponse(
            new JsonResponse(
                [
                    'type' => $exception->getErrorCode(),
                    'status' => $exception->getStatus(),
                    'detail' => $exception->getMessage(),
                ],
                $exception->getStatus()
            )
        );
    }
}
