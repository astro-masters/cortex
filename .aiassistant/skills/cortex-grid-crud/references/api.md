# API Platform: ресурс, выборка и запись

## Ресурс и входные контракты

- Следуй слою модуля `Api/Resource`, `Api/Dto`, `Api/State`, `Application/Service`, `Infrastructure/Doctrine`. Сначала проверь готовые сущность, репозиторий и менеджер.
- В `#[ApiResource]` объяви только нужные `GetCollection`, `Get`, `Post`, `Put`/`Patch`, `Delete`, с `uriTemplate`, `security`, `provider` и `processor`. Для операций записи используй отдельные `input` DTO с Symfony Validator. Если `read: false`, processor сам загружает item по URI и обрабатывает отсутствие объекта.
- GET resource содержит поля отображения, ID и другие публичные данные; он не должен становиться общим DTO для записи. Поля создания/обновления могут различаться. Сопоставление entity → resource держи в существующей factory/mapper модуля.
- `ProcessorInterface::process()` различает операции, проверяет тип входа, получает текущего пользователя, вызывает доменный сервис и возвращает resource либо `null` для удаления. При расширении операций сохраняй принятые в модуле коды ошибок и права.

## Коллекция для `ResourceGrid`

Provider для `GetCollection` берёт `Request` из `$context['request']`, создаёт `GridQuery::fromRequest($request, $allowedFilters, $allowedSort, $defaultPerPage)` и возвращает `GridCollectionResponse($table, $resources, $grid, $total)`. Для GET item возвращает ресурс или `null`. Смотри `ProductProvider`, `RoleProvider` и `UserProvider`; их ветки старого формата существуют ради других потребителей, поэтому не копируй их без реальной потребности.

`$table` должен включать `code`, `searchTitle`, `columns`, `filters`, `pagination`. Даже без фильтра передай `filters: []`; без поиска — `searchTitle: ''`. В `columns[].sortable` отмечай только поля из `$allowedSort` с отображением на безопасные выражения репозитория. Для каждого фильтра `name` — ключ состояния формы, а `key` с `operator` определяют ключ `filter[...]` в URL. Если есть поиск, разреши `query` в `$allowedFilters` и обработай его в репозитории.

`GridQuery` сейчас принимает `page >= 1` и `perPage` из `[$defaultPerPage, 50, 100]`; эти значения должны совпадать с `table.pagination.allowedPerPage`. Он принимает только разрешённые имена фильтров/сортировки и направления `asc|desc`. Даты `>=createdAt`/`<=createdAt` нормализуются им; для других date-полей проверь необходимость отдельной обработки. Дополнительно проверяй доменные значения (ID, enum) до запроса. Не подставляй имя поля или направление из URL напрямую в DQL/SQL.

Репозиторий должен применять одни и те же фильтры к `findGridPage()` и `countGrid()`, стабильный порядок с вторичным ID и `setFirstResult`/`setMaxResults`. `GridCollectionResponse` рассчитывает `meta.cntPages` из общего числа строк. Если GET коллекции уже используют старые клиенты, сохрани их контракт и проверь каждый переход между форматами, как это сделано в текущем `ProductProvider`.

## Проверка

Проверь GET списка без параметров, с фильтром, сортировкой и второй страницей; `total` после фильтра и данные текущей страницы. Проверь неразрешённое поле/значение, GET item, успешные POST и update, ошибки валидации и прав. Для браузерной проверки после сохранения смотри фактический Network-запрос и обновившийся список: typecheck или HTTP 200 по отдельности не доказывают сохранение. Используй существующие проектные инструменты и изолированную тестовую БД для проверок с записью.
