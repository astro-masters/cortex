# Cortex Front

Vue 3 SPA на Vite с Nuxt UI. Серверный рендеринг не используется. PWA кэширует только статическую оболочку приложения; ответы API и рабочие данные остаются сетевыми.

## Запуск

Требуется Node.js 22.13+ или 24+.

```bash
pnpm install --frozen-lockfile
pnpm dev
```

Dev-сервер открывается на `https://cortex.local:3000` и использует сертификат `infra/traefik/certs/cortex.local*.pem`, который создаётся командой `make certs` из корня проекта. Сборка раздаётся через Traefik на `https://cortex.local` сервисом `front` в `compose.dev.yaml`.

HTTP-клиент обращается к `https://api.cortex.local` и отправляет cookie. При необходимости базовый адрес меняется через `VITE_API_BASE_URL` в локальном `.env` (он игнорируется Git). Маршруты SPA обслуживаются `front/nginx.conf`.

## Проверки

```bash
pnpm type-check
pnpm build
```

`pnpm generate:pwa-assets` пересоздаёт иконки PWA из `public/logo.svg`.

В проекте установлен TypeScript 7 для `tsc`. Проверка Vue SFC через `vue-tsc` временно использует совместимый TypeScript 6: текущие Vue Language Tools требуют его программный API. Оба пакета подключены по схеме параллельной установки TypeScript.

## Структура

- `app/` — маршруты, оболочка и подключение библиотек.
- `shared/` — HTTP-клиент, токены, общие элементы и утилиты.
- `modules/` — пользовательские сценарии; внутри каждого модуля располагаются `api/`, `model/`, `ui/`, `pages/` по мере необходимости.

Маршруты модуля описываются в `modules/<name>/router/routes/index.ts` и подключаются дочерними к `/`. Родительский маршрут запускает middleware `auth`; в `meta.middleware` можно указать имя из реестра либо функцию `(from, to, pinia, client)`. `/login` использует отдельный layout.

Токены дизайна определяются в `src/shared/styles/_variables.scss`. `tailwind.css` содержит только импорты Tailwind и Nuxt UI.
