<?php

namespace Tests\Unit\Clients;

use App\Clients\Marketplace\MarketplaceApiClient;
use App\Exceptions\MarketplaceApiException;
use PHPUnit\Framework\TestCase;

class MarketplaceApiClientTest extends TestCase
{
    /**
     * Verifies client fetches non-empty mock order list.
     *
     * @return void
     */
    public function testFetchesMockOrders(): void
    {
        $client = new MarketplaceApiClient(useMock: true);
        $orders = $client->fetchOrders();

        $this->assertIsArray($orders);
        $this->assertGreaterThan(0, count($orders));
        $this->assertEquals('A-10001', $orders[0]->order_id);
    }

    /**
     * Verifies fetched mock order contains required fields.
     *
     * @return void
     */
    public function testMockOrdersHaveValidStructure(): void
    {
        $client = new MarketplaceApiClient(useMock: true);
        $orders = $client->fetchOrders();

        $order = $orders[0];
        $this->assertNotNull($order->order_id);
        $this->assertNotNull($order->marketplace);
        $this->assertNotNull($order->customer);
        $this->assertIsArray($order->items);
    }
}
