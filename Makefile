COMPOSE_FILE  := compose.dev.yaml
COMPOSE       := docker compose -f $(COMPOSE_FILE) --profile cortex
CERTS_DIR     := infra/traefik/certs
DOMAIN        := cortex.local

.PHONY: help init certs net up down restart logs bash bash-postgres db rr ps prune phpstan test status

help: ## Показать список доступных целей
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) \
		| awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-18s\033[0m %s\n", $$1, $$2}'

init: net certs ## Первый запуск: создать сеть и сертификаты

net: ## Создать внешнюю docker-сеть cortex_net (если не существует)
	docker network inspect cortex_net >/dev/null 2>&1 || \
		docker network create cortex_net

certs: ## Сгенерировать TLS-сертификаты через mkcert
	@mkdir -p $(CERTS_DIR)
	mkcert -install
	mkcert \
		-cert-file $(CERTS_DIR)/$(DOMAIN).pem \
		-key-file  $(CERTS_DIR)/$(DOMAIN)-key.pem \
		"$(DOMAIN)" "*.$(DOMAIN)"
	@echo ""
	@echo "  Сертификаты готовы:"
	@echo "    cert: $(CERTS_DIR)/$(DOMAIN).pem"
	@echo "    key:  $(CERTS_DIR)/$(DOMAIN)-key.pem"

up: net ## Запустить все сервисы
	$(COMPOSE) up -d

down: ## Остановить все сервисы
	$(COMPOSE) down

restart: down up ## Перезапустить все сервисы (down + up)

# ─────────────────────────────────────────────────────────────────
logs: ## Логи всех сервисов (Ctrl+C для выхода)
	$(COMPOSE) logs -f --tail=200

logs-api: ## Логи контейнера api
	$(COMPOSE) logs -f api --tail=200

logs-worker: ## Логи worker_internal
	$(COMPOSE) logs -f worker_internal --tail=200

logs-mailpit:
	$(COMPOSE) logs -f mailpit --tail=200
# ─────────────────────────────────────────────────────────────────

bash: ## Войти в контейнер api (zsh)
	docker exec -it cortex_api zsh

bash-postgres: ## Войти в контейнер postgres (sh)
	docker exec -it cortex_postgres sh

db: ## Открыть psql в контейнере postgres
	docker exec -it cortex_postgres psql \
		-U $${POSTGRES_USER:-cortex-user} \
		-d $${POSTGRES_DB:-cortex-db}
# ─────────────────────────────────────────────────────────────────
rr: ## Мягкий рестарт RoadRunner (без остановки php-воркеров)
	docker exec cortex_api rr reset

restart-worker:
	$(COMPOSE) down worker_internal && \
	$(COMPOSE) up -d worker_internal

phpstan: ## Запустить PHPStan для API
	docker exec cortex_api sh -lc 'cd /var/www/api && vendor/bin/phpstan analyse'

test: ## Запустить весь набор PHPUnit тестов API
	docker exec cortex_api sh -lc 'cd /var/www/api && vendor/bin/phpunit'

status:
	$(COMPOSE) ps -a --format 'table {{.Name}}\t{{.Image}}\t{{.Status}}\t{{.Ports}}' | head -35
