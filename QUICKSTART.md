# Quick Start Guide

## Prerequisites

- PHP 8.0+ (available on OpenServer)
- MySQL 5.7+ (available on OpenServer)
- Composer

## Setup (5-10 minutes)

### 1. Create Environment File

```bash
copy .env.example .env
```

### 2. Database Setup

```bash
mysql -u root -e "CREATE DATABASE swapni_marketplace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root swapni_marketplace < database/schema.sql
```

Or manually import using phpMyAdmin.

### 3. Install Dependencies

Install project dependencies:

```bash
composer install
```

### 4. Configuration

Edit `.env`:

```env
DB_DATABASE=swapni_marketplace
DB_USERNAME=root
DB_PASSWORD=

MARKETPLACE_USE_MOCK=true
COURIER_USE_MOCK=true
```

### 5. Run Synchronization

```bash
php artisan orders:sync
```

Expected output format (counts depend on your mock data):

```text
Starting order synchronization...

Synchronization Summary:
  Fetched: <number>
  Imported: <number>
  Skipped: <number>
  Failed: <number>

Synchronization completed successfully.
# or
Synchronization completed with errors.
-----------------------------------------------
```

### 6. Run Web View for Orders

In a separate terminal, start the mock web server:

```bash
php -S 127.0.0.1:18080 mock-api/index.php
```
-----------------------------------------------

Then open in your browser:

- http://127.0.0.1:18080/orders - HTML table with orders (includes Shipment ID and Tracking Number columns)
- http://127.0.0.1:18080/api/orders - JSON list of orders

> Note: this page reads mock JSON data, not MySQL records. Shipment data is visible after running `php artisan orders:sync`.

### View Shipments in PowerShell

Shipment data is stored in the orders table, not in a separate table. Run this command in PowerShell to view shipment ID and tracking number:

    & "F:\prog_files\OpenServer\modules\database\MariaDB-10.5-Win10\bin\mysql.exe" -u root swapni_marketplace -e "SELECT external_order_id, shipment_id, tracking_number FROM orders WHERE shipment_id IS NOT NULL;"

## How It Works

1. **MarketplaceApiClient** fetches mock orders from the configured mock JSON file.
2. **OrderSyncService** processes each order:
   - Checks for duplicates
   - Creates database record
   - Calls **CourierApiClient** to create shipment
   - Stores shipment ID and tracking number
   - Logs results
3. **Orders table** in MySQL stores the data.
4. The command prints a summary and returns an exit code.

## Verify Installation

Check the database:

```bash
mysql -u root -e "USE swapni_marketplace; SELECT * FROM orders;"
```

Check logs:

```bash
type storage\logs\swapni.log
```

## Running Tests

```bash
# Run all tests
vendor/bin/phpunit

# Run specific test
vendor/bin/phpunit tests/Unit/DTO/MarketplaceOrderDataTest.php
```

## Project Files Created

### Configuration

- `.env` - Application configuration (secrets go here)
- `.env.example` - Template for .env
- `.gitignore` - Exclude files from version control
- `composer.json` - PHP dependencies
- `phpunit.xml` - Test configuration
- `pint.json` - Code style rules

### Application Code

#### Contracts (Interfaces)
- `app/Contracts/MarketplaceClientInterface.php`
- `app/Contracts/CourierClientInterface.php`

#### DTOs (Data Transfer Objects)
- `app/DTO/CustomerData.php`
- `app/DTO/MarketplaceOrderData.php`
- `app/DTO/OrderItemData.php`
- `app/DTO/ShipmentData.php`
- `app/DTO/ShipmentRequestData.php`

#### Clients (API Integration)
- `app/Clients/Marketplace/MarketplaceApiClient.php`
- `app/Clients/Courier/CourierApiClient.php`

#### Services (Business Logic)
- `app/Services/OrderSyncService.php`
- `app/Services/SyncResult.php`

#### Models (Database)
- `app/Models/Order.php`

#### Exceptions
- `app/Exceptions/MarketplaceApiException.php`
- `app/Exceptions/CourierApiException.php`

#### Commands (CLI)
- `app/Console/Commands/SyncOrdersCommand.php`

#### Helpers
- `app/helpers.php`

### Database

- `database/migrations/2026_08_19_000000_create_orders_table.php`
- `database/schema.sql` - Alternative SQL schema

### Bootstrap & Framework

- `bootstrap/app.php` - Application initialization
- `bootstrap/test.php` - Test bootstrap
- `artisan` - CLI entry point

### Tests

- `tests/Unit/Services/OrderSyncServiceTest.php`
- `tests/Unit/Clients/MarketplaceApiClientTest.php`
- `tests/Unit/DTO/MarketplaceOrderDataTest.php`

### Documentation

- `README.md` - Complete project documentation
- `CONTRIBUTING.md` - Guidelines for extending

## Architecture Overview

```text
+-----------------------+
|  SyncOrdersCommand    |
+-----------+-----------+
            |
+-----------v-----------+
|   OrderSyncService    |
| - orchestrates flow   |
| - handles errors      |
| - logs results        |
+-----+-----------+-----+
      |           |
+-----v-----+ +---v-----------+
| Marketplace| | CourierClient |
| Client     | | - shipments   |
| - fetch    | | - tracking    |
+----------- + +---------------+
      |
+-----v-------------------+
|      Orders Table       |
|        (MySQL)          |
+-------------------------+
```

## Key Design Decisions

1. **Interfaces First**: Depend on contracts, not implementations
2. **Mock APIs**: Easy testing without external services
3. **DTOs**: Type-safe data boundaries
4. **Database-level Duplicate Prevention**: Unique constraints + application checks
5. **Logging**: Every significant action logged
6. **Error Handling**: Graceful failures with detailed error messages
7. **Clean Architecture**: Separation of concerns (models, services, clients)

## Troubleshooting

### "Command not found: artisan"

Make sure you're in the project directory:

```bash
cd f:\prog_files\OpenServer\domains\swapni.loc
php artisan orders:sync
```

### "Database connection refused"

Ensure MySQL is running and credentials are correct in `.env`:

```bash
mysql -u root -e "SELECT 1;"
```

### "No tables exist"

Import schema manually:

```bash
mysql -u root swapni_marketplace < database/schema.sql
```

### "Permission denied on storage/logs"

Ensure the directory is writable:

```bash
icacls storage\logs /grant Everyone:F /T
```

## Next Steps

1. Integrate with real Marketplace API (see `CONTRIBUTING.md`)
2. Integrate with real Courier API
3. Set up queues for high-volume processing
4. Add webhook handlers for real-time updates
5. Implement comprehensive monitoring
6. Deploy to production infrastructure

---

For detailed documentation, see `README.md`.