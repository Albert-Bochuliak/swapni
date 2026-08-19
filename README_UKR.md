# Інтеграція Замовлень Маркетплейсів і Кур'єрських Відправлень

Охайний, орієнтований на продакшн Laravel-застосунок для синхронізації замовлень із Marketplace API та створення відправлень через Courier API.

## Огляд

Система інтегрується з двома зовнішніми API:

1. **Marketplace API**: отримує нові замовлення клієнтів
2. **Courier API**: створює відправлення та повертає трек-номер

Застосунок зберігає замовлення у локальній БД, запобігає дублям через унікальний композитний ключ, коректно обробляє помилки API та веде логування.

## Архітектура

### Шарова архітектура

```
┌─────────────────────────────────────────────┐
│            CLI Команда (orders:sync)        │
└────────────────┬────────────────────────────┘
                 │
┌────────────────▼────────────────────────────┐
│         Сервісний шар (OrderSyncService)    │
│  - Оркестрація процесу синхронізації        │
│  - Бізнес-логіка                            │
│  - Обробка помилок та логування             │
└───┬────────────────────────────────┬────────┘
    │                                │
┌───▼──────────────────┐   ┌────────▼──────────┐
│ Marketplace Client   │   │ Courier Client    │
│ - Через інтерфейс    │   │ - Через інтерфейс │
│ - Підтримка mock     │   │ - Підтримка mock  │
│ - Обробка помилок    │   │ - Idempotency key │
└───┬──────────────────┘   └────────┬──────────┘
    │                                │
┌───▼──────────────────┬────────────▼──────────┐
│       Зовнішні API або Mock-дані              │
└───────────────────────────────────────────────┘
    │
┌───▼──────────────────────────────────────────┐
│          Eloquent-модель (Order)             │
│  - Збереження в БД                           │
│  - Захист від дублювання                     │
│  - Керування статусами                       │
└───────────────────────────────────────────────┘
    │
┌───▼──────────────────────────────────────────┐
│                MySQL База Даних              │
└───────────────────────────────────────────────┘
```

### Ключові принципи

- **Dependency Inversion**: бізнес-логіка залежить від інтерфейсів, а не від конкретних реалізацій
- **Single Responsibility**: кожен клас має одну чітку відповідальність
- **DTO**: нормалізація вкладених API-відповідей у типобезпечні об'єкти
- **Mock-реалізації**: просте локальне тестування без реальних API
- **Duplicate Prevention**: захист на рівні застосунку + БД
- **Error Handling**: явна обробка помилок з контекстним логуванням
- **Idempotency**: безпечні повтори запитів через idempotency key

### Структура директорій

```
app/
├── Contracts/
│   ├── MarketplaceClientInterface.php
│   └── CourierClientInterface.php
│
├── DTO/
│   ├── CustomerData.php
│   ├── MarketplaceOrderData.php
│   ├── OrderItemData.php
│   ├── ShipmentData.php
│   └── ShipmentRequestData.php
│
├── Clients/
│   ├── Marketplace/
│   │   └── MarketplaceApiClient.php
│   └── Courier/
│       └── CourierApiClient.php
│
├── Services/
│   ├── OrderSyncService.php
│   └── SyncResult.php
│
├── Models/
│   └── Order.php
│
├── Exceptions/
│   ├── MarketplaceApiException.php
│   └── CourierApiException.php
│
└── Console/
    └── Commands/
        └── SyncOrdersCommand.php
```

## Дизайн Бази Даних

### Таблиця orders

```sql
CREATE TABLE orders (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    marketplace VARCHAR(50),
    external_order_id VARCHAR(100),
    UNIQUE KEY unique_marketplace_order (marketplace, external_order_id),

    customer_name VARCHAR(255),
    customer_email VARCHAR(255),
    customer_street VARCHAR(255),
    customer_city VARCHAR(100),
    customer_postal_code VARCHAR(20),

    status VARCHAR(50) DEFAULT 'pending',
    shipment_id VARCHAR(100),
    tracking_number VARCHAR(100),
    failure_reason TEXT,

    created_at TIMESTAMP,
    updated_at TIMESTAMP,

    INDEX idx_marketplace (marketplace),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);
```

### Модель статусів

```
pending
    ↓
    ├─→ shipment_created (успішно створено відправлення)
    │   ↓
    │   completed
    │
    └─→ failed (помилка під час обробки)
```

## Захист Від Дублів

### Рівень застосунку

Перед створенням замовлення перевіряється наявність запису з тією ж парою `marketplace + external_order_id`.

### Рівень БД

Встановлено композитний унікальний індекс:

```php
$table->unique(['marketplace', 'external_order_id']);
```

Це фінальний бар'єр від дублювання у конкурентних сценаріях.

## Встановлення

### Передумови

- PHP 8.3+
- MySQL 5.7+ або MariaDB
- OpenServer

### Кроки

1. Перейти в директорію проєкту:

```bash
cd f:\prog_files\OpenServer\domains\swapni.loc
```

2. Створити `.env` з шаблону:

```bash
copy .env.example .env
```

3. Налаштувати БД у `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=swapni_marketplace
DB_USERNAME=root
DB_PASSWORD=
```

4. Створити БД:

```bash
mysql -u root -e "CREATE DATABASE swapni_marketplace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

5. Запустити міграції:

```bash
mysql -u root swapni_marketplace < database/schema.sql
```

## Конфігурація

```env
# Marketplace API
MARKETPLACE_API_URL=http://localhost:8080/api
MARKETPLACE_API_TOKEN=your-marketplace-token
MARKETPLACE_USE_MOCK=true
MARKETPLACE_MOCK_FILE=f:\prog_files\OpenServer\domains\swapni.loc\storage\mock\marketplace_orders.json

# Courier API
COURIER_API_URL=http://localhost:8081/api
COURIER_API_TOKEN=your-courier-token
COURIER_USE_MOCK=true

# Logging
LOG_CHANNEL=stack
LOG_LEVEL=debug
```

Ніколи не комітьте реальні секрети у `.env`.

## Запуск Синхронізації

```bash
php artisan orders:sync
```

Приклад виводу:

```
Starting order synchronization...

Synchronization Summary:
  Fetched: 5
  Imported: 3
  Skipped: 1
  Failed: 1

Synchronization completed with errors.
```

## Запуск Web-перегляду Mock-ордерів

В окремому терміналі запустіть PHP-сервер:

```bash
php -S 127.0.0.1:18080 mock-api/index.php
```

Відкрийте у браузері:

- http://127.0.0.1:18080/orders — HTML-таблиця ордерів із колонками Shipment ID та Tracking Number
- http://127.0.0.1:18080/api/orders — JSON ордерів

> Ця сторінка показує mock JSON-дані, а не записи з MySQL. Дані посилок (Shipment ID, Tracking Number) з'являться після запуску `php artisan orders:sync`.

## Обробка Помилок

### Marketplace API

- Timeout: фіксується в логах, синхронізація завершується з помилкою
- Невалідна відповідь: кидається виняток валідації
- Некоректні поля: помилка під час мапінгу DTO

### Courier API

- Timeout: замовлення позначається `failed`, помилка логуються
- Невалідна відповідь: замовлення `failed`
- Мережева помилка: замовлення `failed`

### База даних

- Порушення унікальності: інтерпретується як дубль, замовлення пропускається
- Помилка підключення: синхронізація зупиняється з exit code 1

## Idempotency і дубльовані відправлення

### Проблема

```
Application → POST /shipments → Courier creates shipment → Network timeout
```

Система не знає, чи посилку реально створено.

### Рішення

`CourierApiClient` передає `Idempotency-Key`, сформований зі стабільного ідентифікатора замовлення.

```php
private function generateIdempotencyKey(string $orderId): string
{
    return hash('sha256', 'shipment-' . $orderId);
}
```

Якщо кур'єр підтримує ідемпотентність, повторний запит із тим самим ключем має повернути той самий результат, а не створювати нову посилку.

### Поточне обмеження

Mock Courier не гарантує реальну ідемпотентність, тому для продакшну потрібна нативна підтримка `Idempotency-Key` у сторонньому API.

## Тестування

### Запуск тестів

```bash
php artisan test
vendor/bin/phpunit
```

### Що перевіряємо

1. Імпорт нового замовлення
2. Збереження даних клієнта
3. Обробку дублів
4. Створення shipment і збереження tracking number
5. Помилки API (timeout, invalid response)
6. Edge cases (порожній список, некоректні поля)

## SOLID Принципи

### SRP

- `MarketplaceApiClient`: отримання замовлень
- `CourierApiClient`: створення відправлень
- `OrderSyncService`: оркестрація синхронізації
- `Order`: модель збережених даних

### OCP

Новий маркетплейс додається новою реалізацією `MarketplaceClientInterface` без змін `OrderSyncService`.

### LSP

Mock і real-клієнти взаємозамінні, якщо реалізують той самий інтерфейс.

### ISP

Інтерфейси вузькі: окремо для маркетплейсу й кур'єра.

### DIP

Сервісний шар залежить від абстракцій (`MarketplaceClientInterface`, `CourierClientInterface`).

## Архітектурні Рішення

### Чому інтерфейси

Щоб легко змінювати джерела даних, писати тести з моками та масштабувати інтеграції.

### Чому DTO

Щоб мати чіткий і типобезпечний контракт між зовнішнім API і бізнес-логікою.

### Чому сервісний шар

Щоб не змішувати бізнес-правила з роботою HTTP-клієнта, команд і моделей.

### Чому унікальний індекс

Перевірка через `exists()` не захищає від race condition. Унікальний індекс у БД захищає.

## Короткі Відповіді На Питання З ТЗ

### 1. Що змінити для 100 000 замовлень на добу?

Перевести імпорт у черги (Redis/SQS), обробляти замовлення батчами та рознести обробку на воркери горизонтально. Додати rate limiting, retry/backoff і моніторинг черг/помилок. На рівні БД посилити індекси та оптимізувати запис великих пакетів.

### 2. Як уникнути дубльованого shipment при timeout від Courier?

Використовувати `Idempotency-Key`, побудований зі стабільного ключа (`marketplace + external_order_id`). Повторний запит надсилати з тим самим ключем, а не «сліпо» створювати новий POST. Також додати reconciliation-процес (перевірка статусу відправлень після timeout).

### 3. Як підключити 10+ маркетплейсів із різними форматами?

Зробити окремий адаптер-клієнт на кожен маркетплейс, усі реалізують `MarketplaceClientInterface`. Кожен адаптер мапить свій payload у нормалізований DTO, щоб бізнес-логіка працювала з єдиним форматом. Вибір і налаштування клієнтів винести в конфіг та контейнер залежностей.

### 4. Що покрити автотестами в першу чергу?

Спочатку критичний бізнес-потік: імпорт, дедуплікація, створення shipment, коректні статуси. Далі — помилки інтеграцій (timeout/5xx/invalid payload) і edge cases. Після цього — інтеграційні тести сценарію синхронізації end-to-end.

## Масштабування

Для high-load сценарію потрібні:

- Черги і воркери
- Батчова обробка
- Асинхронні виклики зовнішніх API
- Горизонтальне масштабування
- Моніторинг, алерти, failed jobs
- Оптимізація індексів БД

## Підтримка Багатьох Маркетплейсів

Приклад підходу:

```
MarketplaceClientInterface
        ↓
AllegroClient / AmazonClient / EbayClient / ShopifyClient
        ↓
Normalized DTO
        ↓
OrderSyncService
```

## Стратегія Тестування

Пріоритет тестів:

1. Імпорт і дедуплікація
2. Створення відправлень
3. Обробка помилок API
4. Граничні кейси
5. Інтеграційні тести

## Явна Примітка До ТЗ

------------------------------------------
"Важливо: не очікуємо production-ready системи за 60-90 хвилин. Поточне рішення реалізує ключовий бізнес-потік, базову архітектуру, валідацію даних, обробку помилок і тестове покриття для критичних сценаріїв."


Якщо певну частину не встигаємо реалізувати в межах цього часу, у README коротко описано, як саме це має бути зроблено у реальному проєкті: черги й воркери для high-load, повна idempotency на стороні Courier API, retry/backoff, моніторинг, метрики та розширення інтеграцій для 10+ маркетплейсів.
## Як Це Реалізувати У Реальному Проєкті

1. Розділити потік на два етапи: ingest замовлень і orchestration відправлень, щоб масштабувати їх незалежно.
2. Винести обробку в черги: окремі job-и для імпорту, дедуплікації, створення відправлень і timeout-reconciliation.
3. Забезпечити сувору idempotency: бізнес-ключ (marketplace + external_order_id), стабільний Idempotency-Key, журнал повторів.
4. Додати state machine для статусів замовлень із явними та валідованими переходами.
5. Реалізувати adapter-підхід для кожного маркетплейсу за спільними контрактами + окремі payload-to-DTO мапери.
6. Посилити зовнішні виклики: retry з exponential backoff, circuit breaker, timeout-політики, dead-letter queue.
7. Оптимізувати БД: цільові індекси, batch-операції запису, concurrency-safe оновлення.
8. Додати observability: структуровані логи з correlation ID, метрики (latency, error rate, throughput, queue lag), SLA-алерти.
9. Покрити систему трьома рівнями тестів: unit, integration, contract-тести для зовнішніх API.
10. Налаштувати delivery-практики: CI, статичний аналіз, zero-downtime міграції, feature flags і rollback playbook-и.


## Обмеження Поточної Реалізації

1. Реальні Marketplace/Courier інтеграції не завершені (є mock)
2. Немає повноцінної черги для великого навантаження
3. Немає централізованого моніторингу/метрик
4. Потрібна production-перевірка idempotency на стороні Courier

## Корисні Посилання

- [Laravel Documentation](https://laravel.com/docs)
- [PHPUnit Documentation](https://phpunit.de/documentation.html)

---

Побудовано з акцентом на чисту архітектуру, розширюваність і практичність для технічного завдання.
