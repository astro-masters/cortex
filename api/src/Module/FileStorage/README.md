# Файловое хранилище

Модуль хранит метаданные файлов в PostgreSQL, а содержимое — в приватном
S3-совместимом хранилище. Предметные модули сохраняют только идентификатор файла
и отвечают за его бизнес-смысл.

## HTTP API

- `POST /files` — загрузить multipart-поле `file` размером до 60 МБ;
- `GET /files/{id}` — получить метаданные;
- `GET /files/{id}/content` — скачать содержимое;
- `DELETE /files/{id}` — удалить содержимое и метаданные файла.

Операции требуют разрешений `file.upload`, `file.view` и `file.delete`. Новые разрешения
синхронизируются командой `identity:rbac:sync`.

## Хранилища

В dev-контуре `files.storage` направлен в MinIO. Bucket создаёт одноразовый
Compose-сервис `minio_init`. В тестовом окружении используется локальный
Flysystem adapter, поэтому обычный PHPUnit не зависит от сети и MinIO.

Переменные окружения:

- `FILE_STORAGE_SOURCE` — Flysystem storage service, в dev это `files.storage.s3`;
- `S3_ENDPOINT` — внутренний S3 endpoint;
- `S3_REGION` — регион подписи запросов;
- `S3_ACCESS_KEY` и `S3_SECRET_KEY` — учётные данные;
- `S3_BUCKET` — приватный bucket.

Проверка реального storage adapter:

```shell
php bin/console file-storage:probe
```

Команда записывает временный объект, читает его, сверяет содержимое и удаляет.
