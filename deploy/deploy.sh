#!/usr/bin/env sh
set -eu

revision="${1:?Нужен SHA опубликованного коммита}"
case "$revision" in
  *[!0-9a-f]*|'')
    echo 'SHA коммита должен состоять из шестнадцатеричных символов.' >&2
    exit 2
    ;;
esac

cd /opt/cortex

if [ ! -s .env ] || [ ! -s api/config/jwt/private.pem ] || [ ! -s api/config/jwt/public.pem ]; then
  echo 'Отсутствуют production.env или JWT-ключи в api/config/jwt.' >&2
  exit 2
fi

export API_IMAGE="ghcr.io/astro-masters/cortex-api:$revision"
export FRONT_IMAGE="ghcr.io/astro-masters/cortex-front:$revision"

compose() {
  docker compose --env-file .env -f вщслук-compose.yaml "$@"
}

compose config --quiet
compose pull api worker_internal outbox_relay front
compose up -d --wait postgres
compose run --rm --no-deps migrate
compose up -d --wait api worker_internal outbox_relay front
compose ps
