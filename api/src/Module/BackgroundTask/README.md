# Фоновые задачи

Модуль хранит состояние фоновых задач, публикует сообщения через transactional
outbox, ведёт историю попыток и отправляет приватные обновления прогресса в
Mercure.

## Подключение сообщения модуля

Сообщение должно реализовать `TaskAwareMessageInterface`, содержать только
идентификаторы и простые сериализуемые значения. Класс обработчика в сообщение
не передаётся: обработчик регистрируется через `#[AsMessageHandler]`.

Постановка выполняется в одной транзакции с созданием бизнес объекта:

```php
$task = $tasks->create(
    'estimate.import',
    ConfirmationMode::Required,
    $user,
    'estimate_import',
    $importId,
);

$message = new ParseEstimateFile(
    $task->getId()->toRfc4122(),
    Uuid::v7()->toRfc4122(),
    $fileId->toRfc4122(),
);

$tasks->enqueue($task, $message);
$entityManager->flush();
```

`OutboxMessage` фиксируется в той же транзакции. Команда
`background-task:outbox:publish --watch` передаёт сообщение в RabbitMQ.

## Прогресс и подтверждение

Обработчик получает `TaskProgressReporterInterface` и сообщает стадии через
`report()`. Для сценария с подтверждением вызывается `waitForConfirmation()`.
После подтверждения модуль создаёт новое сообщение и вызывает
`BackgroundTaskManager::continueAfterConfirmation()`.

Обновления прогресса следует выполнять до финальной транзакции бизнес импорта.
Финальная транзакция атомарно сохраняет документы, движения и outbox события.

Для ожидаемой ошибки файла обработчик выбрасывает `TaskFailedException` с
безопасным кодом и сообщением. Необработанная ошибка получает общий код без
публикации технических деталей пользователю.

## Ручной повтор

Модуль операции реализует `RetryMessageFactoryInterface`. API
`POST /background-tasks/{id}/retry` создаёт новую попытку и новое сообщение.
Без зарегистрированной фабрики API возвращает `409`.

## Диагностика

```shell
php bin/console app:background-task:probe
```

Команда возвращает идентификатор задачи. Успешная задача подтверждает цепочку
PostgreSQL outbox → RabbitMQ → worker → Mercure.

## Переменные окружения

- `RABBITMQ_DSN` — DSN с отдельным vhost установки;
- `RABBITMQ_DEFAULT_VHOST` — vhost встроенного RabbitMQ в Docker;
- `MERCURE_URL` — внутренний URL hub;
- `MERCURE_PUBLIC_URL` — публичный URL hub;
- `MERCURE_JWT_SECRET` — общий секрет API и hub;
- `MERCURE_ISSUER` — стабильный issuer токенов;
- `TASK_TOPIC_BASE` — базовый URI приватных topics задач.
