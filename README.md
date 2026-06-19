# Delivery Service (TMS SaaS)

Мини-сервис управления заказами доставки с **multi-tenant** архитектурой на Laravel 12 и PHP 8.2+.

## Возможности

- Multi-tenant доступ через заголовок `X-API-Key`
- REST API для управления заказами
- Назначение курьеров и контроль переходов статусов
- История статусов заказа
- Идемпотентное создание заказа по `external_id`
- Фоновая автоматическая отмена «зависших» заказов (`new` > 30 минут)

## Архитектура

Проект построен по **слоям** (Clean Architecture / SOLID):

```
app/
├── Domain/              # Бизнес-правила: enum статусов, domain exceptions
├── Application/         # Use cases: DTO, сервисы, контракты репозиториев
├── Infrastructure/      # Eloquent models и реализации репозиториев
└── Http/                # Controllers, Form Requests, API Resources
```

**Ключевые решения:**

| Принцип | Реализация |
|---------|------------|
| **SRP** | Контроллеры только маршрутизируют запросы; бизнес-логика в `OrderService` |
| **OCP** | Переходы статусов инкапсулированы в `OrderStatus` enum |
| **LSP / ISP** | Репозитории через интерфейсы — легко подменить Eloquent |
| **DIP** | Сервисы зависят от контрактов, не от Eloquent |
| **DRY** | Единый метод `transition()` для смены статуса + истории |
| **KISS** | Laravel Queue + Scheduler для фоновых задач |

**Multi-tenancy:** middleware `ResolveTenant` определяет tenant по API-ключу. Все запросы к БД фильтруются по `tenant_id` на уровне репозиториев.

## Быстрый старт (локально)

### Требования

- PHP 8.1+
- Composer
- SQLite (по умолчанию) или PostgreSQL / MySQL

### Установка

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

API: `http://127.0.0.1:8000/api`

### Тестовые tenant-ключи (после seed)

| Tenant | API Key |
|--------|---------|
| Alpha Logistics | `tenant-alpha-key` |
| Beta Delivery | `tenant-beta-key` |

## Docker (PostgreSQL + Redis)

```bash
docker compose up --build
docker compose exec app php artisan migrate --seed
```

Сервис: `http://localhost:8080/api`

Фоновые процессы:
- `queue` — обработка jobs
- `scheduler` — запуск `CancelStaleNewOrdersJob` каждые 5 минут

## Переменные окружения

| Переменная | Описание | По умолчанию |
|------------|----------|--------------|
| `DB_CONNECTION` | Драйвер БД (`sqlite`, `pgsql`, `mysql`) | `sqlite` |
| `DB_DATABASE` | Имя БД / путь к SQLite | `database/database.sqlite` |
| `QUEUE_CONNECTION` | Очередь (`sync`, `redis`, `database`) | `database` |

Для PostgreSQL:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=delivery
DB_USERNAME=delivery
DB_PASSWORD=secret
```

## API

Все запросы требуют заголовок:

```
X-API-Key: tenant-alpha-key
```

### Создать заказ

```http
POST /api/orders
Content-Type: application/json
X-API-Key: tenant-alpha-key

{
  "external_id": "order-1001",
  "customer_name": "Иван Иванов",
  "phone": "+79001234567",
  "pickup_address": "ул. Ленина, 1",
  "delivery_address": "ул. Пушкина, 10",
  "delivery_date": "2026-06-20"
}
```

Идемпотентность: повторный запрос с тем же `external_id` вернёт существующий заказ (`200`).

### Список заказов

```http
GET /api/orders?status=new&delivery_date=2026-06-20&page=1&per_page=15
X-API-Key: tenant-alpha-key
```

### Получить заказ

```http
GET /api/orders/1
X-API-Key: tenant-alpha-key
```

### Назначить курьера

```http
POST /api/orders/1/assign
Content-Type: application/json
X-API-Key: tenant-alpha-key

{
  "courier_id": 1
}
```

### Изменить статус

```http
POST /api/orders/1/status
Content-Type: application/json
X-API-Key: tenant-alpha-key

{
  "status": "delivering"
}
```

Допустимые переходы:

| Из | В |
|----|---|
| `new` | `assigned`, `cancelled` |
| `assigned` | `delivering`, `cancelled` |
| `delivering` | `delivered`, `cancelled` |
| любой (кроме `delivered`, `cancelled`) | `cancelled` |

## Фоновая задача

Scheduler каждые 5 минут ставит в очередь `CancelStaleNewOrdersJob`, который находит заказы в статусе `new` старше 30 минут и диспатчит `CancelStaleOrderJob` для каждого.

Отмена выполняется в транзакции с `lockForUpdate` — защита от повторной отмены.

```bash
php artisan schedule:work
php artisan queue:work
```

## Тесты

```bash
php artisan test
```
