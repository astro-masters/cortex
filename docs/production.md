# Публикация Cortex

GitHub Actions проверяет API через PHPStan и PHPUnit на отдельном временном PostgreSQL `cortex_ci`, собирает фронт, а после push в `main` публикует два образа GHCR и запускает их на сервере. В CI нет URL и учётных данных production-БД. Публикация требует однократной настройки сервера и секретов GitHub.

## Сервер

Для проекта выделите `/opt/cortex` владельцу SSH-пользователя публикации. Проверьте общую сеть контейнеров `infra-traefik-1`, `infra-mercure-1` и `infra-rabbitmq-1`:

```sh
docker inspect infra-traefik-1 infra-mercure-1 infra-rabbitmq-1 --format '{{.Name}} {{json .NetworkSettings.Networks}}'
```

Укажите её точное имя в `INFRA_NETWORK`. Для Compose проекта `infra` обычное имя — `infra_default`, но его нужно проверить на сервере. У Traefik должен быть Docker provider, entrypoint `websecure` и TLS resolver с именем из `TRAEFIK_CERT_RESOLVER`. DNS имена `cortex.astromasters.ru`, `api.cortex.astromasters.ru`, `mercure.astromasters.ru` должны указывать на этот Traefik. Существующие Traefik и Mercure не входят в `../docker-compose.yaml`.

Перенесите `deploy/production.example` из репозитория в `/opt/cortex/deploy/production.example` на сервер. Затем на сервере:

```sh
mkdir -p /opt/cortex/deploy/runtime/jwt
cp /opt/cortex/deploy/production.example /opt/cortex/deploy/production.env
chmod 600 /opt/cortex/deploy/production.env
```

Заполните `production.env` реальными значениями. `POSTGRES_PASSWORD` и пароль в `DATABASE_URL` должны совпадать; в URL специальные символы пароля кодируются через percent-encoding. PostgreSQL поднимается только этим проектом, без опубликованного порта, с отдельным томом `cortex_prod_postgres_data`. Для загрузок используется том `cortex_prod_file_storage` с `FILE_STORAGE_SOURCE=files.storage.local`; API и воркер видят одинаковые файлы.

Создайте отдельную RSA-пару для production в `/opt/cortex/deploy/runtime/jwt/private.pem` и `public.pem`. Укажите пароль приватного ключа как `JWT_PASSPHRASE` и дайте UID 1000 внутри API-контейнера право чтения ключей. Например, с установленным OpenSSL:

```sh
cd /opt/cortex/deploy/runtime/jwt
openssl genpkey -algorithm RSA -aes-256-cbc -pkeyopt rsa_keygen_bits:4096 -out private.pem
openssl pkey -in private.pem -pubout -out public.pem
chmod 600 private.pem
chmod 644 public.pem
sudo chown 1000:1000 private.pem public.pem
```

`RABBITMQ_DSN` должен вести к существующему сервису `rabbitmq` в сети `infra`; используйте отдельную учётную запись и vhost, если они выделены проекту. `MERCURE_URL` обращается к `mercure` внутри этой сети, а `MERCURE_PUBLIC_URL` — к `https://mercure.astromasters.ru/.well-known/mercure`. Секрет `MERCURE_JWT_SECRET` должен совпадать с ключами публикации и подписки существующего hub; его CORS должен разрешать `https://cortex.astromasters.ru`, а issuer — `https://api.cortex.astromasters.ru`. Эти настройки выполняются в существующем `infra`, отдельно от проекта Cortex.

## GitHub

Создайте environment `production` и секреты `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_SSH_KEY`, `DEPLOY_KNOWN_HOSTS`. Последний содержит проверенную строку `known_hosts` сервера; workflow не получает ключ хоста из сети вслепую. SSH-пользователь должен иметь доступ к Docker и запись в `/opt/cortex`. GitHub `GITHUB_TOKEN` используется для публикации и получения образов GHCR; убедитесь, что пакетам разрешён доступ из этого репозитория.

Для первого запуска сначала завершите настройку сервера. Следующий push в `main` после успешных проверок соберёт образы с тегом SHA, передаст `../docker-compose.yaml` и `deploy.sh` на сервер, применит миграции и запустит API, воркер, outbox relay, фронт и собственный PostgreSQL. Миграции выполняются только на сервере при публикации; CI применяет их исключительно к временной БД `cortex_ci`. Скрипт не удаляет тома. Перед первым заполнением важными данными настройте резервное копирование PostgreSQL и тома файлов.

После публикации проверьте `https://api.cortex.astromasters.ru/health`, вход на `https://cortex.astromasters.ru`, загрузку файла и событие через Mercure. Внутреннюю картину контейнеров покажет `docker compose --env-file deploy/production.env -f compose.prod.yaml ps` в `/opt/cortex`.
