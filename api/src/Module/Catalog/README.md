# Catalog API

Каталог хранит только товары и единицы измерения. Он не зависит от смет, работ и складов. Точное совпадение названия после trim, схлопывания Unicode-пробелов и
Unicode lowercase разрешает существующий товар. Пунктуация, цифры и маркировка сохраняются. Одно нормализованное название с другой единицей — конфликт
размерности; soft-deleted товар автоматически не восстанавливается.

## API и права

Все идентификаторы BIGINT возвращаются десятичными строками. Денежные/нормативные значения также передаются строками.

| Endpoint                                   | Операция         | Право                                              |
|--------------------------------------------|------------------|----------------------------------------------------|
| `/measurement-units`                       | GET, POST        | `catalog.view`, `catalog.create`                   |
| `/measurement-units/{id}`                  | GET, PUT, DELETE | `catalog.view`, `catalog.update`, `catalog.delete` |
| `/measurement-units/{unitId}/aliases`      | GET, POST        | `catalog.view`, `catalog.create`                   |
| `/measurement-units/{unitId}/aliases/{id}` | DELETE           | `catalog.delete`                                   |
| `/products`                                | GET, POST        | `catalog.view`, `catalog.create`                   |
| `/products/{id}`                           | GET, PUT, DELETE | `catalog.view`, `catalog.update`, `catalog.delete` |

Коллекции имеют `page` и `itemsPerPage` (по умолчанию 30, максимум 100). Товары поддерживают поиск `title` и фильтр `metricId`. При создании товара обязательны
`metricId` и `metricRate`; единица товара после создания неизменяема. PUT меняет название и норму. Используемые товар/единицу удалить нельзя.

```json
POST /products
{
  "title": "Кабель ВВГнг 3×2.5",
  "metricId": "12",
  "metricRate": "1.000000"
}
```

Единицы добавляются явно или командой начального наполнения `catalog:seed-measurement-units`; запускать destructive fixtures не требуется. Алиасы нормализуются
тем же правилом и уникальны глобально.

## Сопоставление нормы при импорте сметы

Предпросмотр не создаёт Product. Если точное название и единица найдены, но `metricRate` отличается, строка блокирует публикацию до явного решения через
`POST /estimate-imports/{importId}/catalog-resolutions`.

```json
{
  "rowId": "45",
  "decision": "use_catalog_rate",
  "expectedProductId": "12",
  "expectedMetricId": "3",
  "expectedMetricRate": "1.000000"
}
```

`use_catalog_rate` оставляет каталожную норму; `update_catalog_rate` принимает норму из сметы и дополнительно требует `catalog.update`. Ожидаемые значения
защищают от решения по устаревшему предпросмотру. Публикация всегда создаёт новую версию сметы и не меняет снимки ранее опубликованных позиций.
