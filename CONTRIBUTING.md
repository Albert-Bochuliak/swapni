# Contributing

## Code Style

Ensure code follows PSR-12:

```bash
vendor/bin/pint
```

## Adding a New Marketplace

1. Create a new client in `app/Clients/Marketplace/`:

```php
namespace App\Clients\Marketplace;

use App\Contracts\MarketplaceClientInterface;
use App\DTO\MarketplaceOrderData;

class AmazonClient implements MarketplaceClientInterface
{
    public function fetchOrders(): array
    {
        // Implement Amazon-specific logic
        // Return array of MarketplaceOrderData
    }
}
```

2. Add environment variables to `.env.example`:

```env
AMAZON_API_URL=...
AMAZON_API_TOKEN=...
```

3. Register in bootstrap/app.php (future: use config):

```php
$container->singleton('marketplace.amazon', function() {
    return new AmazonClient();
});
```

4. Update `OrderSyncService` to fetch from all registered marketplaces.

The key is: **Always return `MarketplaceOrderData` DTO** from your client, regardless of the source API format.

## Adding a New Courier

1. Create a new client in `app/Clients/Courier/`:

```php
namespace App\Clients\Courier;

use App\Contracts\CourierClientInterface;
use App\DTO\ShipmentData;
use App\DTO\ShipmentRequestData;

class FedexClient implements CourierClientInterface
{
    public function createShipment(ShipmentRequestData $request): ShipmentData
    {
        // Implement Fedex-specific logic
        // Return ShipmentData
    }
}
```

2. Register and inject into `OrderSyncService`.

Same pattern: **Always return `ShipmentData` DTO**.

## Testing Your Integration

1. Create unit tests in `tests/Unit/Clients/`:

```php
class AmazonClientTest extends TestCase
{
    public function testFetchesOrdersFromAmazon(): void
    {
        $client = new AmazonClient();
        $orders = $client->fetchOrders();
        
        $this->assertIsArray($orders);
        $this->assertInstanceOf(MarketplaceOrderData::class, $orders[0]);
    }
}
```

2. Run tests:

```bash
vendor/bin/phpunit tests/Unit/Clients/AmazonClientTest.php
```

## Debugging

Enable detailed logging:

```env
LOG_LEVEL=debug
```

Logs are written to `storage/logs/swapni.log`.

## Performance

For high-volume syncs (10K+ orders), consider:

1. **Batch processing**: Process orders in chunks
2. **Async HTTP**: Use Guzzle concurrent requests
3. **Database indexing**: Ensure indexes on `(marketplace, external_order_id)`
4. **Queue workers**: Offload to background jobs

---

## Architecture Principles to Follow

- **Depend on interfaces, not concrete classes**
- **DTOs as boundaries**: API responses → DTO → Business logic
- **Single Responsibility**: Each class does one thing
- **Error handling**: Never silently swallow exceptions
- **Logging**: Log what matters (not implementation details)
- **Testing**: Unit test business logic, mock external dependencies

