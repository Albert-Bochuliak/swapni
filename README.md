# Marketplace Orders & Courier Integration

A clean, production-minded Laravel application that synchronizes orders from marketplace APIs and creates shipments through courier services.

## Overview

This system integrates with two external APIs:

1. **Marketplace API**: Fetches new customer orders
2. **Courier API**: Creates shipments and retrieves tracking numbers

The application maintains a local database of orders, prevents duplicates through unique composite constraints, handles API failures gracefully, and provides comprehensive logging.

## Architecture

### Layered Architecture

```
┌─────────────────────────────────────────────┐
│         CLI Command (SyncOrdersCommand)     │
└────────────────┬────────────────────────────┘
                 │
┌────────────────▼────────────────────────────┐
│      Service Layer (OrderSyncService)       │
│  - Orchestrates sync workflow               │
│  - Handles business logic                   │
│  - Manages error handling & logging         │
└───┬────────────────────────────────┬────────┘
    │                                │
┌───▼──────────────────┐   ┌────────▼──────────┐
│  Marketplace Client  │   │  Courier Client    │
│  - Interface based   │   │  - Interface based │
│  - Mock support      │   │  - Mock support    │
│  - Error handling    │   │  - Idempotency key │
└───┬──────────────────┘   └────────┬──────────┘
    │                                │
┌───▼──────────────────┬────────────▼──────────┐
│     External APIs or Mock Data                │
└───────────────────────────────────────────────┘
    │
┌───▼──────────────────────────────────────────┐
│          Eloquent Models (Order)              │
│  - Database persistence                      │
│  - Unique constraint enforcement             │
│  - Status management                         │
└───────────────────────────────────────────────┘
    │
┌───▼──────────────────────────────────────────┐
│             MySQL Database                    │
└───────────────────────────────────────────────┘
```

### Key Design Principles

- **Dependency Inversion**: Business logic depends on interfaces, not concrete implementations
- **Single Responsibility**: Each class has one clear purpose
- **DTOs**: Normalize deeply nested API responses into type-safe objects
- **Mock Implementations**: Easy testing without real API calls
- **Duplicate Prevention**: Database-level unique constraint + application-level checks
- **Error Handling**: Graceful failure handling with detailed logging
- **Idempotency**: Safe retry mechanism using idempotency keys

### Directory Structure

```
app/
├── Contracts/                    # Interfaces for dependency injection
│   ├── MarketplaceClientInterface.php
│   └── CourierClientInterface.php
│
├── DTO/                         # Data Transfer Objects
│   ├── CustomerData.php
│   ├── MarketplaceOrderData.php
│   ├── OrderItemData.php
│   ├── ShipmentData.php
│   └── ShipmentRequestData.php
│
├── Clients/                     # API Client Implementations
│   ├── Marketplace/
│   │   └── MarketplaceApiClient.php
│   └── Courier/
│       └── CourierApiClient.php
│
├── Services/                    # Business Logic
│   ├── OrderSyncService.php
│   └── SyncResult.php
│
├── Models/                      # Eloquent Models
│   └── Order.php
│
├── Exceptions/                  # Custom Exceptions
│   ├── MarketplaceApiException.php
│   └── CourierApiException.php
│
└── Console/
    └── Commands/
        └── SyncOrdersCommand.php
```

## Database Design

### Orders Table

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

### Order Status Flow

```
pending
    ↓
    ├─→ shipment_created (successful flow)
    │   ↓
    │   completed
    │
    └─→ failed (error during shipment creation)
```

## Duplicate Prevention

### Application Level

Before creating an order, we check if it already exists:

```php
$existing = Order::byMarketplaceAndOrderId(
    $marketplaceOrder->marketplace,
    $marketplaceOrder->order_id
)->first();

if ($existing) {
    // Skip this order
}
```

### Database Level

A unique composite constraint on `(marketplace, external_order_id)` ensures that even if two processes attempt concurrent import, only one will succeed:

```php
$table->unique(['marketplace', 'external_order_id']);
```

The application handles `UniqueConstraintViolationException` gracefully and logs it as a skipped duplicate.

## Installation

### Prerequisites

- PHP 8.3+
- MySQL 5.7+ or MariaDB
- OpenServer (or any PHP-capable local environment)

### Setup

1. **Clone or extract** the project to an OpenServer domain:

```bash
cd f:\prog_files\OpenServer\domains\swapni.loc
```

2. **Create `.env` file** from example:

```bash
copy .env.example .env
```

3. **Configure database** in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=swapni_marketplace
DB_USERNAME=root
DB_PASSWORD=
```

4. **Create database**:

```bash
mysql -u root -e "CREATE DATABASE swapni_marketplace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

5. **Run migrations**:

```bash
php artisan migrate
```

## Configuration

### Environment Variables

```env
# Marketplace API
MARKETPLACE_API_URL=http://localhost:8080/api
MARKETPLACE_API_TOKEN=your-marketplace-token
MARKETPLACE_USE_MOCK=true

# Courier API
COURIER_API_URL=http://localhost:8081/api
COURIER_API_TOKEN=your-courier-token
COURIER_USE_MOCK=true

# Logging
LOG_CHANNEL=stack
LOG_LEVEL=debug
```

**Never commit `.env` with real credentials.**

## Running Synchronization

### Basic Command

```bash
php artisan orders:sync
```

### Example Output

```
Starting order synchronization...

Synchronization Summary:
  Fetched: 5
  Imported: 3
  Skipped: 1
  Failed: 1

Synchronization completed with errors.
```

## Error Handling

### Marketplace API Failures

- **Timeout**: Logged, synchronization continues
- **Invalid Response**: Exception caught, entire sync aborted with exit code 1
- **Missing Fields**: DTO validation throws `InvalidArgumentException`

### Courier API Failures

- **Timeout**: Order marked as `failed`, logged, synchronization continues
- **Invalid Response**: Order marked as `failed`, logged, synchronization continues
- **Network Error**: Order marked as `failed`, synchronization continues

### Database Failures

- **Unique Constraint Violation**: Treated as duplicate, order skipped (logged as warning)
- **Connection Error**: Entire sync aborted with exit code 1

All errors are logged with context:

```log
[2026-08-19 10:30:15] local.ERROR: Courier API error {
  "order_id": 42,
  "external_order_id": "A-10001",
  "exception": "CourierApiException",
  "message": "Courier API timeout"
}
```

## Idempotency & Duplicate Shipments

### The Problem

```
Application → POST /shipments → Courier creates shipment → Network timeout
```

The application cannot know if the shipment was actually created.

### The Solution

The `CourierApiClient` generates an **Idempotency-Key** header:

```php
private function generateIdempotencyKey(string $orderId): string
{
    return hash('sha256', 'shipment-' . $orderId);
}
```

The key is stable and based on `$orderId`, so retries use the same key.

**In production**, the Courier API should implement idempotency on their side:

```
If Idempotency-Key matches a previous request,
return the cached response instead of creating a duplicate.
```

### Current Limitation

The mock `CourierApiClient` does NOT implement true idempotency. In a production integration, **always request idempotency support from the Courier API**.

## Testing

### Running Tests

```bash
php artisan test
vendor/bin/phpunit
```

### Test Coverage

Tests verify:

1. **Order Import**: New orders are persisted correctly
2. **Duplicate Handling**: Existing orders are skipped; unique constraint works
3. **Shipment Creation**: Shipment ID and tracking number are stored
4. **Error Scenarios**:
   - Marketplace API timeout
   - Marketplace API invalid response
   - Courier API timeout
   - Courier API failure
5. **Edge Cases**:
   - Empty order list
   - Concurrent duplicate imports
   - Missing required fields

### Test Quality

Tests focus on **business behavior**, not implementation details:

- Meaningful names: `testSyncFetchesOrdersFromMarketplace`
- Mocked external dependencies
- Behavior-driven assertions
- No testing of framework internals

## SOLID Principles

### Single Responsibility Principle (SRP)

Each class has one reason to change:

- `MarketplaceApiClient`: Fetch orders from Marketplace
- `CourierApiClient`: Create shipments via Courier
- `OrderSyncService`: Orchestrate the sync workflow
- `Order`: Represent a persisted order in the database

### Open/Closed Principle (OCP)

Adding a new marketplace requires **no changes** to `OrderSyncService`:

```php
// To support Amazon orders, just create a new implementation:
class AmazonClient implements MarketplaceClientInterface { ... }

// Bind it in the service container, no changes to business logic.
```

### Liskov Substitution Principle (LSP)

All `MarketplaceClientInterface` implementations are interchangeable:

```php
$client = env('USE_MOCK') 
    ? new MarketplaceApiClient(useMock: true)
    : new RealMarketplaceApiClient();

// Same interface, can swap freely
$orders = $client->fetchOrders();
```

### Interface Segregation Principle (ISP)

Interfaces are focused:

- `MarketplaceClientInterface`: Only `fetchOrders()` method
- `CourierClientInterface`: Only `createShipment()` method

**Not** one huge `ExternalApiInterface`.

### Dependency Inversion Principle (DIP)

`OrderSyncService` depends on interfaces:

```php
public function __construct(
    private MarketplaceClientInterface $marketplaceClient,
    private CourierClientInterface $courierClient,
) {}
```

Not on concrete implementations.

## Architecture Decisions

### Why Interfaces?

Enables testing with mocks, supports multiple implementations (mock, HTTP, queue-based), makes the system extensible.

### Why DTOs?

Marketplace API returns deeply nested JSON. DTOs provide:

- Type safety
- Clear structure
- Validation at boundaries
- Separation from framework (serializable anywhere)

### Why Service Layer?

Keeps business logic separate from:

- Database queries (Models)
- Command handling (Console Commands)
- External integrations (Clients)

Easier to unit test, reuse, and understand.

### Why Unique Constraints?

Application-level checks can race. Database-level constraints guarantee atomicity.

## Scaling to 100,000 Orders/Day

### How I Would Build This In A Real Project

1. Split the flow into two stages: order ingest and shipment orchestration, to reduce coupling and scale independently.
2. Move processing to queues: separate jobs for import, deduplication, shipment creation, and timeout reconciliation.
3. Enforce strict idempotency: business key (`marketplace + external_order_id`), stable `Idempotency-Key`, and replay history storage.
4. Add a state machine for order statuses so transitions are explicit and validated.
5. Use adapter-based integrations per marketplace behind shared contracts, with dedicated payload-to-DTO mappers.
6. Harden external calls with retry + exponential backoff, circuit breaker, timeout policies, and dead-letter queues.
7. Strengthen the database layer with focused indexes, batch writes, and concurrency-safe update strategies.
8. Add observability: structured logs with correlation IDs, metrics (latency/error rate/throughput/queue lag), and SLA alerts.
9. Cover 3 test levels: unit, integration, and contract tests for external APIs.
10. Set up delivery discipline: CI pipeline, static analysis, zero-downtime migrations, feature flags, and rollback playbooks.
### Current Limitations

At 100,000 orders/day, the synchronous approach will struggle:

- **Single process**: Takes minutes to process each sync batch
- **No parallelization**: Marketplace and Courier calls are sequential
- **Database**: No connection pooling or optimization
- **Logging**: Synchronous file I/O bottleneck

### Recommended Changes

#### 1. Queue-Based Processing

```
Marketplace Fetch
    ↓
Enqueue Order Jobs
    ↓
Distribute to N worker processes
    ↓
Each worker: Import → Create Shipment
    ↓
Store results
```

Use Laravel Queues (Redis, SQS) to distribute work across multiple workers.

#### 2. Batch Operations

Instead of:

```php
foreach ($orders as $order) {
    $this->processOrder($order);  // Individual DB queries
}
```

Use:

```php
Order::insert($ordersArray);  // Single batch insert
```

Reduces database round-trips from N to 1.

#### 3. Async HTTP Calls

Use `Guzzle` with concurrent requests:

```php
$promises = [];
foreach ($orders as $order) {
    $promises[] = $this->courierClient->createShipmentAsync($order);
}
$results = \GuzzleHttp\Promise\settle($promises)->wait();
```

Parallelizes Courier API calls instead of sequential.

#### 4. Database Optimization

- Add connection pooling (ProxySQL, PgBouncer)
- Increase MySQL `max_connections`
- Tune `innodb_buffer_pool_size`
- Add read replicas for reporting queries

#### 5. Rate Limiting & Retry Logic

Marketplaces and couriers have rate limits. Implement:

- **Exponential backoff**: Retry failed imports with increasing delays
- **Circuit breaker**: Stop retrying if API is down
- **Failed job queue**: Retry failed orders later

#### 6. Monitoring & Alerts

- Monitor queue depth
- Alert on high failure rates
- Track sync duration
- Log slowest operations

#### 7. Horizontal Scaling

- Deploy N worker instances
- Share queue infrastructure (Redis, RabbitMQ)
- Use load balancer for HTTP APIs

### Expected Performance

With these optimizations:

- **100,000 orders**: ~5 minutes (vs ~30 minutes synchronously)
- **Parallelism**: 10 concurrent workers × 10 orders/sec = 100 orders/sec
- **Infrastructure**: Minimal additional cost with cloud auto-scaling

## Multiple Marketplaces Support

To integrate 10+ marketplaces (Allegro, Amazon, eBay, Shopify, etc.):

### Strategy Pattern

Each marketplace has different:

- Payload format
- Authentication
- Order status values
- Customer data structure

Use the **Adapter pattern**:

```php
interface MarketplaceClientInterface
{
    public function fetchOrders(): array; // Returns normalized DTOs
}

class AllegroClient implements MarketplaceClientInterface { ... }
class AmazonClient implements MarketplaceClientInterface { ... }
class EbayClient implements MarketplaceClientInterface { ... }
```

Each adapter:

1. Authenticates uniquely
2. Parses their specific format
3. **Returns normalized `MarketplaceOrderData` DTO**

### Configuration

```php
// config/marketplaces.php
return [
    'allegro' => [
        'client' => AllegroClient::class,
        'url' => env('ALLEGRO_API_URL'),
        'token' => env('ALLEGRO_API_TOKEN'),
    ],
    'amazon' => [
        'client' => AmazonClient::class,
        'url' => env('AMAZON_API_URL'),
        'token' => env('AMAZON_API_TOKEN'),
    ],
    'ebay' => [
        'client' => EbayClient::class,
        'url' => env('EBAY_API_URL'),
        'token' => env('EBAY_API_TOKEN'),
    ],
];
```

### Service Container Binding

```php
// app/Providers/MarketplaceProvider.php
foreach (config('marketplaces') as $name => $config) {
    $this->container->singleton(
        'marketplace.' . $name,
        $config['client']
    );
}
```

### Fetching from All Marketplaces

```php
private function fetchFromAllMarketplaces(): array
{
    $orders = [];
    
    foreach (config('marketplaces') as $name => $config) {
        try {
            $client = app('marketplace.' . $name);
            $orders = array_merge($orders, $client->fetchOrders());
        } catch (MarketplaceApiException $e) {
            Log::error("Failed to fetch from $name", ['error' => $e->getMessage()]);
            // Continue with other marketplaces
        }
    }
    
    return $orders;
}
```

### Handling Different Data Structures

If Amazon returns different field names:

```php
class AmazonClient implements MarketplaceClientInterface
{
    public function fetchOrders(): array
    {
        $rawOrders = $this->callAmazonApi();
        
        return array_map(function($amazonOrder) {
            // Map Amazon format to normalized DTO
            return new MarketplaceOrderData(
                order_id: $amazonOrder['OrderId'],
                marketplace: 'amazon',
                customer: new CustomerData(
                    name: $amazonOrder['BuyerInfo']['Name'],
                    email: $amazonOrder['BuyerInfo']['Email'],
                    // ... map other fields
                ),
                items: [],
            );
        }, $rawOrders);
    }
}
```

### Courier Abstraction

Similarly, support multiple couriers:

```php
interface CourierClientInterface
{
    public function createShipment(ShipmentRequestData $request): ShipmentData;
}

class DPDClient implements CourierClientInterface { ... }
class GLSClient implements CourierClientInterface { ... }
class FedexClient implements CourierClientInterface { ... }
```

Select which courier based on order region:

```php
$courier = $order->postal_code < 20000 
    ? app(DPDClient::class)
    : app(GLSClient::class);

$shipment = $courier->createShipment($request);
```

## Testing Strategy

### Priority 1: Order Import & Duplicate Prevention

**Why?** Core business logic. If broken, system fails catastrophically.

- Import new order
- Store all customer fields
- Detect and skip duplicates
- Unique constraint enforcement

### Priority 2: Courier Integration

**Why?** Revenue impact. Failed shipments = unhappy customers.

- Shipment creation
- Tracking number storage
- Error handling

### Priority 3: Error Scenarios

**Why?** Real world is messy. Must handle timeouts, network errors, malformed responses.

- API timeouts
- HTTP 5xx responses
- Malformed JSON
- Missing fields

### Priority 4: Edge Cases

**Why?** Prevents subtle bugs in production.

- Empty order list
- Duplicate orders in same batch
- Concurrent imports
- Database constraints

### Priority 5: Integration (Optional)

Full end-to-end sync. Lower priority because if Priority 1-3 pass, integration usually works.

## Code Quality

### PSR-12 Compliance

Run:

```bash
vendor/bin/pint
vendor/bin/pint --test
```

### Type Declarations

All public methods have return types:

```php
public function fetchOrders(): array { ... }
public function createShipment(ShipmentRequestData $request): ShipmentData { ... }
```

### Constructor Property Promotion

```php
// ❌ Old
public function __construct(private OrderSyncService $service) {}

// ✅ New
public function __construct(private OrderSyncService $service) {}
```

### No Magic Strings

Status values defined as class constants:

```php
// ❌ Bad
$order->status = 'pending';

// ✅ Good
$order->status = Order::STATUS_PENDING;
```

### No Hardcoded Credentials

All secrets via `.env`:

```php
// ❌ Bad
$token = 'abc123xyz';

// ✅ Good
$token = env('MARKETPLACE_API_TOKEN');
```

## Limitations & Production Considerations

### How I Would Build This In A Real Project

1. Split the flow into two stages: order ingest and shipment orchestration, to reduce coupling and scale independently.
2. Move processing to queues: separate jobs for import, deduplication, shipment creation, and timeout reconciliation.
3. Enforce strict idempotency: business key (`marketplace + external_order_id`), stable `Idempotency-Key`, and replay history storage.
4. Add a state machine for order statuses so transitions are explicit and validated.
5. Use adapter-based integrations per marketplace behind shared contracts, with dedicated payload-to-DTO mappers.
6. Harden external calls with retry + exponential backoff, circuit breaker, timeout policies, and dead-letter queues.
7. Strengthen the database layer with focused indexes, batch writes, and concurrency-safe update strategies.
8. Add observability: structured logs with correlation IDs, metrics (latency/error rate/throughput/queue lag), and SLA alerts.
9. Cover 3 test levels: unit, integration, and contract tests for external APIs.
10. Set up delivery discipline: CI pipeline, static analysis, zero-downtime migrations, feature flags, and rollback playbooks.
### Current Limitations

1. **Mock API only**: Real HTTP integration requires implementation
2. **No idempotency**: Mock Courier doesn't handle retries safely
3. **No queue workers**: Single-process synchronous only
4. **No metrics**: No Prometheus/Datadog integration
5. **No database connection pooling**: Not suitable for 10K+ orders/hour
6. **Logging to file**: No log aggregation (ELK, Splunk, etc.)

### Production Checklist

- [ ] Implement real Marketplace API clients (OAuth, webhooks, pagination)
- [ ] Implement Idempotency-Key support in Courier integration
- [ ] Set up queue workers (Redis, SQS)
- [ ] Add database replicas and read optimization
- [ ] Implement circuit breaker pattern
- [ ] Add comprehensive monitoring & alerting
- [ ] Implement log aggregation
- [ ] Add rate limiting
- [ ] Implement failed job reconciliation
- [ ] Add distributed tracing
- [ ] Set up backup & disaster recovery
- [ ] Implement webhook handlers (instead of polling)
- [ ] Add API versioning strategy
- [ ] Document SLA & error budgets

## Support

For questions or issues, refer to:

- [Laravel Documentation](https://laravel.com/docs)
- [PHPUnit Documentation](https://phpunit.de/documentation.html)
- Architecture decisions documented in this README

---

**Built with clean architecture principles. Designed to scale.**
