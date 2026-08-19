<?php

namespace Tests\Unit\Services;

use App\Contracts\CourierClientInterface;
use App\Contracts\MarketplaceClientInterface;
use App\DTO\CustomerData;
use App\DTO\MarketplaceOrderData;
use App\DTO\OrderItemData;
use App\DTO\ShipmentData;
use App\DTO\ShipmentRequestData;
use App\Exceptions\CourierApiException;
use App\Exceptions\MarketplaceApiException;
use App\Models\Order;
use App\Services\OrderSyncService;
use PHPUnit\Framework\TestCase;

class OrderSyncServiceTest extends TestCase
{
    private OrderSyncService $service;
    private \PHPUnit\Framework\MockObject\MockObject $marketplaceClientMock;
    private \PHPUnit\Framework\MockObject\MockObject $courierClientMock;

    /**
     * Prepares service instance and dependency mocks before each test.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->marketplaceClientMock = $this->createMock(MarketplaceClientInterface::class);
        $this->courierClientMock = $this->createMock(CourierClientInterface::class);
        
        $this->service = new OrderSyncService(
            $this->marketplaceClientMock,
            $this->courierClientMock
        );
    }

    /**
     * Verifies sync imports fetched orders and increments counters.
     *
     * @return void
     */
    public function testSyncFetchesOrdersFromMarketplace(): void
    {
        $order = $this->createTestOrderData();
        
        $this->marketplaceClientMock
            ->expects($this->once())
            ->method('fetchOrders')
            ->willReturn([$order]);

        $this->courierClientMock
            ->expects($this->once())
            ->method('createShipment')
            ->willReturn(new ShipmentData('SHP-123', 'TRACK-123'));

        $result = $this->service->sync();

        $this->assertEquals(1, $result->fetched);
        $this->assertEquals(1, $result->imported);
    }

    /**
     * Verifies sync handles marketplace client exception as failure.
     *
     * @return void
     */
    public function testHandlesMarketplaceApiException(): void
    {
        $this->marketplaceClientMock
            ->expects($this->once())
            ->method('fetchOrders')
            ->willThrowException(
                MarketplaceApiException::timeout('allegro')
            );

        $result = $this->service->sync();

        $this->assertEquals(1, $result->failed);
        $this->assertEquals(1, $result->getExitCode());
    }

    /**
     * Verifies sync handles courier exception and marks run as failed.
     *
     * @return void
     */
    public function testHandlesCourierApiException(): void
    {
        $order = $this->createTestOrderData();
        
        $this->marketplaceClientMock
            ->expects($this->once())
            ->method('fetchOrders')
            ->willReturn([$order]);

        $this->courierClientMock
            ->expects($this->once())
            ->method('createShipment')
            ->willThrowException(
                CourierApiException::timeout()
            );

        $result = $this->service->sync();

        $this->assertEquals(1, $result->failed);
    }

    /**
     * Verifies successful run returns zero exit code.
     *
     * @return void
     */
    public function testReturnsProperExitCode(): void
    {
        $this->marketplaceClientMock
            ->expects($this->once())
            ->method('fetchOrders')
            ->willReturn([]);

        $result = $this->service->sync();

        $this->assertEquals(0, $result->getExitCode());
    }

    /**
     * Builds normalized test order fixture used by service tests.
     *
     * @return MarketplaceOrderData
     */
    private function createTestOrderData(): MarketplaceOrderData
    {
        return new MarketplaceOrderData(
            order_id: 'A-10001',
            marketplace: 'allegro',
            customer: new CustomerData(
                name: 'Jan Kowalski',
                email: 'jan@example.com',
                street: 'Testowa 1',
                city: 'Warsaw',
                postal_code: '00-191',
            ),
            items: [
                new OrderItemData(
                    ean: '5901234567890',
                    quantity: 2,
                    price: 49.99,
                ),
            ],
        );
    }
}
