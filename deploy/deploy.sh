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

if [ ! -s deploy/production.env ] || [ ! -s deploy/runtime/jwt/private.pem ] || [ ! -s deploy/runtime/jwt/public.pem ]; then
  echo 'Отсутствуют production.env или JWT-ключи в /opt/cortex/deploy.' >&2
  exit 2
fi

export API_IMAGE="ghcr.io/astro-masters/cortex-api:$revision"
export FRONT_IMAGE="ghcr.io/astro-masters/cortex-front:$revision"

compose() {
  docker compose --env-file deploy/production.env -f compose.prod.yaml "$@"
}

compose config --quiet
compose pull api worker_internal outbox_relay front
compose up -d --wait postgres
compose run --rm --no-deps migrate
compose up -d --wait api worker_internal outbox_relay front
compose ps
