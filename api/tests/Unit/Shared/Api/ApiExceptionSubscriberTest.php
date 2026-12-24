<?php

declare(strict_types=1);

namespace Cortex\Tests\Unit\Shared\Api;

use Cortex\Module\BackgroundTask\Application\Exception\BackgroundTaskException;
use Cortex\Module\Catalog\Application\Exception\CatalogException;
use Cortex\Module\Estimate\Application\Exception\EstimateException;
use Cortex\Module\FileStorage\Application\Exception\FileStorageException;
use Cortex\Module\Identity\Application\Exception\IdentityException;
use Cortex\Module\Inventory\Application\Exception\InventoryException;
use Cortex\Module\Project\Application\Exception\ProjectException;
use Cortex\Shared\Api\Exception\ApiExceptionSubscriber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Throwable;

final class ApiExceptionSubscriberTest extends TestCase
{
    #[DataProvider('apiExceptions')]
    public function testModuleExceptionsKeepTheirJsonResponse(Throwable $exception, int $status, string $type, string $detail): void
    {
        $event = $this->event($exception);

        new ApiExceptionSubscriber()->onException($event);

        self::assertInstanceOf(Response::class, $event->getResponse());
        self::assertSame($status, $event->getResponse()->getStatusCode());
        self::assertSame([
            'type' => $type,
            'status' => $status,
            'detail' => $detail,
        ], json_decode($event->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR));

        if ($exception instanceof EstimateException) {
            self::assertSame($type, $exception->getErrorCode());
        }
    }

    /** @return iterable<string, array{Throwable, int, string, string}> */
    public static function apiExceptions(): iterable
    {
        yield 'background task' => [new BackgroundTaskException('Задача недоступна.', 409, 'task_unavailable'), 409, 'task_unavailable', 'Задача недоступна.'];
        yield 'catalog' => [new CatalogException('Товар не найден.', 404, 'product_not_found'), 404, 'product_not_found', 'Товар не найден.'];
        yield 'estimate' => [new EstimateException('Некорректная смета.', 422, 'estimate_invalid_row'), 422, 'estimate_invalid_row', 'Некорректная смета.'];
        yield 'file storage' => [new FileStorageException('Файл недоступен.', 503, 'file_unavailable'), 503, 'file_unavailable', 'Файл недоступен.'];
        yield 'identity' => [new IdentityException('Доступ запрещён.', 403, 'access_denied'), 403, 'access_denied', 'Доступ запрещён.'];
        yield 'inventory' => [new InventoryException('Склад занят.', 409, 'warehouse_conflict'), 409, 'warehouse_conflict', 'Склад занят.'];
        yield 'project' => [new ProjectException('Договор не найден.', 404, 'contract_not_found'), 404, 'contract_not_found', 'Договор не найден.'];
    }

    public function testUnrelatedExceptionDoesNotReplaceKernelResponse(): void
    {
        $event = $this->event(new RuntimeException('Ошибка.'));

        new ApiExceptionSubscriber()->onException($event);

        self::assertNull($event->getResponse());
    }

    private function event(Throwable $exception): ExceptionEvent
    {
        $kernel = new class implements HttpKernelInterface {
            public function handle(Request $request, int $type = self::MAIN_REQUEST, bool $catch = true): Response
            {
                return new Response();
            }
        };

        return new ExceptionEvent($kernel, new Request(), HttpKernelInterface::MAIN_REQUEST, $exception);
    }
}
