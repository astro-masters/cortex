# AstroMasters DynamicForm

Пакет Symfony 8+ для описания динамических форм и хранения настроек их отображения. Пакет не содержит ссылок на классы Cortex.

## Локальная разработка

В Cortex пакет подключён как Composer `path`-репозиторий из `api/packages/AstroMasters/DynamicForm` и установлен символьной ссылкой. После переноса в отдельный репозиторий нужно заменить источник Composer, сохранив имя `astromasters/dynamic-form`.

Бандл регистрирует `DynamicFormRegistry` и автоматически добавляет тег `astromasters.dynamic_form_builder` сервисам, реализующим `DynamicFormBuilderInterface`. Приложение регистрирует свои builders обычным autowiring. Пакет не создаёт HTTP-маршруты: приложение само определяет права и адреса формы.

Сущность `DynamicFormSettings` хранит `name`, `code`, списки `visibleFields` и `sortFields`, UUID `userIdentity` и словарь `options`. `userIdentity = null` означает общие настройки; сочетание `code` и пользователя уникально. UUID хранится без связи с сущностью пользователя приложения. Doctrine обнаруживает сущность через бандл.

Бандл сам добавляет каталог `migrations/` в конфигурацию Doctrine Migrations. В приложении не требуется добавлять путь в `doctrine_migrations.yaml`: стандартная команда `php bin/console doctrine:migrations:migrate` применит миграцию пакета вместе с миграциями приложения. Установка Composer и регистрация бандла сами по себе не меняют базу данных.
