# Inventory API

Inventory хранит склады, связь склад–товар, черновики документов, остатки и неизменяемые движения. В первой очереди есть ручной приход и его сторно. Товары на
складе регистрируются при первом проведении; приёмка не требует сметы или договора. Work и группы сметы складскими позициями не становятся.

## API и права

| Endpoint                                            | Операция               | Право                                  |
|-----------------------------------------------------|------------------------|----------------------------------------|
| `/warehouses`, `/warehouses/{id}`                   | GET, POST, PUT, DELETE | `inventory.view/create/update/delete`  |
| `/warehouses/{warehouseId}/products`                | GET                    | `inventory.view`                       |
| `/warehouses/{warehouseId}/balances`                | GET                    | `inventory.view`                       |
| `/inventory-documents`, `/inventory-documents/{id}` | GET, POST, PUT, DELETE | `inventory.view/create/update/delete`  |
| `/inventory-documents/{documentId}/lines`           | GET, POST              | `inventory.view`, `inventory.create`   |
| `/inventory-documents/{documentId}/lines/{id}`      | PUT, DELETE            | `inventory.update`, `inventory.delete` |
| `/inventory-documents/{id}/post`                    | POST                   | `inventory.post`                       |
| `/inventory-documents/{id}/reverse`                 | POST                   | `inventory.reverse`                    |

Склад требует адрес. Широта и долгота задаются парой в диапазонах [-90, 90] и [-180, 180]. Коллекции постраничные (30 по умолчанию, максимум 100). Удаление
склада с ненулевым остатком запрещено.

Создайте черновик и строки, затем проведите его отдельным запросом:

```json
POST /inventory-documents
{
    "warehouseId": "7",
    "number": "ПР-2026-001",
    "documentDate": "2026-10-14",
    "requestKey": "receipt-2026-001"
}

POST /inventory-documents/31/lines
{
    "productId": "12",
    "quantity": "25.0000"
}

POST /inventory-documents/31/post
```

`requestKey` делает создание черновика идемпотентным; тот же ключ с другим содержимым даёт конфликт. Единица строки берётся с товара. Проводить можно только
непустой черновик прихода с активным складом, товаром и единицей. Повторный `/post` не создаёт движения повторно.

Сторно доступно только для проведённого прихода:

```json
POST /inventory-documents/31/reverse
{
    "reason": "Исправление ошибочной приёмки"
}
```

Причина обязательна. Сторно создаёт отдельный проведённый документ с зеркальными строками и отрицательными движениями; исходный документ и движения остаются
неизменными. Повтор возвращает тот же документ сторно. CHECK БД и транзакционная проверка не допускают отрицательный остаток.

Все BIGINT идентификаторы и decimal quantities (`NUMERIC(18,4)`) представлены строками JSON. Остаток нельзя менять напрямую через PUT: его источником служат
движения. Связи, использованные документами, защищены от удаления; документы и история доступны для аудита.
