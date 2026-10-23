# Публикация Cortex на предпроизводственный сервер

GitHub Actions проверяет API через PHPStan и PHPUnit на отдельном временном PostgreSQL `cortex_ci`, собирает фронт, а после push в `main` публикует два образа GHCR и запускает их на сервере. В CI нет URL и учётных данных production-БД. Публикация требует однократной настройки сервера и секретов GitHub.

## Сервер

Для проекта выделите `/opt/projects/cortex` владельцу SSH-пользователя публикации. Проверьте общую сеть Traefik `infra-traefik-1` и RabbitMQ `infra-rabbitmq-1`:

```sh
docker inspect infra-traefik-1 infra-rabbitmq-1 --format '{{.Name}} {{json .NetworkSettings.Networks}}'
```

Укажите сеть Traefik в `INFRA_NETWORK`; на текущем сервере это `traefik-public`. У Traefik должен быть Docker provider, entrypoint `websecure` и TLS resolver с именем из `TRAEFIK_CERT_RESOLVER`. DNS имена `cortex.astromasters.ru`, `api.cortex.astromasters.ru`, `mercure.cortex.astromasters.ru` должны указывать на этот Traefik. Для `mercure.cortex.astromasters.ru` будет выпущен отдельный TLS-сертификат; сам hub работает внутри проекта, а Traefik проксирует к нему HTTPS-запросы.

Перенесите `deploy/production.example` из репозитория в `/opt/projects/cortex/deploy/production.example` на сервер. Затем на сервере:

```sh
mkdir -p /opt/projects/cortex/deploy/runtime/jwt
cp /opt/projects/cortex/deploy/production.example /opt/projects/cortex/.env
chmod 600 /opt/projects/cortex/.env
```

Заполните `.env` и `api/.env` реальными значениями. `POSTGRES_PASSWORD` и пароль в `DATABASE_URL` должны совпадать; в URL специальные символы пароля кодируются через percent-encoding. Используйте в `DATABASE_URL` хост `cortex_db`, чтобы не попасть в общий PostgreSQL. PostgreSQL публикует порт `5432` для подключения из программ управления БД. В `deploy/postgres/pg_hba.conf` разрешены только адреса `72.56.72.137`, `38.180.194.147`, `155.212.168.57` и `206.223.246.213`; внутренние сети Docker оставлены для сервисов проекта, остальные сетевые подключения отклоняются. В клиенте укажите публичный IP сервера, порт `5432`, базу, пользователя и пароль из `.env`. Дополнительно ограничьте порт `5432/tcp` этими же адресами в firewall панели хостинга. У PostgreSQL остаётся отдельный том `cortex_prod_postgres_data`. Для загрузок используется том `cortex_prod_file_storage`; API и воркер видят одинаковые файлы.

Создайте отдельную RSA-пару в `/opt/projects/cortex/deploy/runtime/jwt/private.pem` и `public.pem`. Укажите пароль приватного ключа как `JWT_PASSPHRASE` и дайте UID 1000 внутри API-контейнера право чтения ключей. Например, с установленным OpenSSL:

```sh
cd /opt/projects/cortex/deploy/runtime/jwt
openssl genpkey -algorithm RSA -aes-256-cbc -pkeyopt rsa_keygen_bits:4096 -out private.pem
openssl pkey -in private.pem -pubout -out public.pem
chmod 600 private.pem
chmod 644 public.pem
sudo chown 1000:1000 private.pem public.pem
```

`RABBITMQ_DSN` должен вести к существующему сервису `rabbitmq` в сети `shared-backend`; указанный в DSN vhost и права пользователя нужно создать заранее. Mercure запускается отдельным контейнером проекта: API и фоновые процессы публикуют события по внутреннему адресу `http://mercure/.well-known/mercure`, браузер подписывается по `https://mercure.cortex.astromasters.ru/.well-known/mercure?match=<тема>`. Сгенерируйте уникальный `MERCURE_JWT_SECRET` командой `openssl rand -base64 32`: тот же ключ Compose передаёт API и hub. CORS hub разрешает `https://cortex.astromasters.ru`, issuer токенов — `https://api.cortex.astromasters.ru`. Для работы браузерной подписки нужен DNS имени `mercure.cortex.astromasters.ru` на сервер и HTTPS-маршрут Traefik.

## GitHub

Создайте environment `production` и секреты `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_SSH_KEY`, `DEPLOY_KNOWN_HOSTS`. Последний содержит проверенную строку `known_hosts` сервера; workflow не получает ключ хоста из сети вслепую. SSH-пользователь должен иметь доступ к Docker и запись в `/opt/projects/cortex`. GitHub `GITHUB_TOKEN` используется для публикации и получения образов GHCR. Если пакет `symfony-rr` закрыт, в его настройках разрешите репозиторию `cortex` доступ для Actions: иначе сборка не сможет скачать базовый образ даже после входа в GHCR.

Для первого запуска сначала завершите настройку сервера, включая DNS `mercure.cortex.astromasters.ru` и `MERCURE_JWT_SECRET` в `.env`. Следующий push в `main` после успешных проверок соберёт образы с тегом SHA, передаст `docker-compose.yaml` и `deploy.sh` на сервер, скачает готовые образы, применит миграции и запустит API, воркер, outbox relay, фронт, Mercure и собственный PostgreSQL. Миграции выполняются только на сервере при публикации; CI применяет их исключительно к временной БД `cortex_ci`. Скрипт не удаляет тома. Перед первым заполнением важными данными настройте резервное копирование PostgreSQL, тома файлов и тома `mercure_data`.

После публикации проверьте `https://api.cortex.astromasters.ru/health`, вход на `https://cortex.astromasters.ru`, загрузку файла и событие через Mercure. Состояние контейнеров покажет `docker compose --env-file .env -f docker-compose.yaml ps` в `/opt/projects/cortex`.
