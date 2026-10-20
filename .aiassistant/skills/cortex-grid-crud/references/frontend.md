# Frontend: страница реестра

## Связка компонентов

1. Добавь в `front/src/modules/<module>/api/` тип строки и функции записи через `useApiClient`/`ApiClient`, как в `catalog/api/index.ts` или `identity/api/index.ts`. `ResourceGrid` сам выполняет GET коллекции по `uri`; отдельный загрузчик списка для него не нужен. Загрузчики вариантов формы нужны, если select/multiselect получает данные отдельно.
2. На странице используй `<ResourceGrid ref="grid" uri="/<resource>" :row-actions="rowActions">` и `#actions` для кнопки создания. `rowActions` работает с `row.original`; предлагай только реально доступные операции. После мутации `await grid.value?.refresh()`.
3. Для создания/редактирования храни `drawerMode`, выбранную строку, `drawerOpen`, `formState`, `saving`, `saveError`. При открытии сбрасывай устаревшие значения и ошибки. Для редактирования заполняй только изменяемые поля. Если строки грида недостаточно, загрузи GET item перед заполнением.
4. Описывай `DynamicFormDefinition` через `schema.required/properties` и `ui.fields`, согласованные с соответствующим input DTO. Для режима edit исключай immutable-поля и из схемы, и из отправляемого тела. Проверь реальный renderer для `widget`; форма принимает `:definition`, `:state`, `:busy`, `@submit` и слот `#actions="{ submit }"`.
5. Показывай форму в `<UDrawer v-model:open="drawerOpen" direction="right">`. Кнопка сохранения вызывает `submit`, обработчик выбирает POST/PUT/PATCH по операции resource. После успеха обнови таблицу и закрой drawer; после ошибки оставь введённые данные и покажи сообщение. Удаление, если нужно, подтверждай через `UModal`.
6. Подключи страницу в роутере модуля и в существующей навигации, если это новый раздел. Повторно используй оформление страницы модуля (`IdentityPageShell` в identity).

## Контракт `ResourceGrid`

Ответ GET коллекции имеет вид:

```json
{
  "table": {
    "code": "module-resources",
    "searchTitle": "названию",
    "columns": [{ "key": "title", "label": "Название", "sortable": true }],
    "filters": [],
    "pagination": { "defaultPerPage": 30, "allowedPerPage": [30, 50, 100] }
  },
  "collection": [],
  "meta": { "page": 1, "perPage": 30, "total": 0, "cntPages": 0 }
}
```

`table.code` должен быть устойчивым и уникальным: `GridTable` хранит настройки колонок по имени. Ключи колонок должны присутствовать в JSON строки. Поддерживаемые `format` в `ResourceGrid`: `join`, `map`, `badges`; проверь код перед добавлением нового формата.

`ResourceGrid` переносит из URL только `page`, `perPage`, `filter[...]`, `sort[...]`. `useGridQuery` строит `filter[query]`, `filter[<key>]`, `filter[>=<key>]`, `filter[<=<key>]` из `name`/`key`/`operator` поля. Сортировка уходит как `sort[<key>]=asc|desc`. При изменении фильтра или сортировки страница сбрасывается. `GridTable` показывает фильтр, когда есть `filters` или `searchTitle`; слот действий виден и без них.

Для поля фильтра используй `name`, `key`, `widget`, `label`; при необходимости `operator`, `items`, `datasource` и `schema` согласно `GridTableFilterField`/`FormFieldUi`. Значения фильтра и сортировки должны принимать provider и репозиторий. `searchTitle` — часть подписи «Поиск по ...»; пустая строка скрывает поиск.
