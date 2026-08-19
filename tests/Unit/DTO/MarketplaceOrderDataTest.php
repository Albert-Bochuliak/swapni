<?php

namespace Tests\Unit\DTO;

use App\DTO\CustomerData;
use App\DTO\MarketplaceOrderData;
use PHPUnit\Framework\TestCase;

class MarketplaceOrderDataTest extends TestCase
{
    /**
     * Verifies DTO is correctly created from valid nested payload.
     *
     * @return void
     */
    public function testCreatesOrderFromArray(): void
    {
        $data = [
            'order_id' => 'A-10001',
            'marketplace' => 'allegro',
            'customer' => [
                'name' => 'Jan Kowalski',
                'email' => 'jan@example.com',
                'street' => 'Testowa 1',
                'city' => 'Warsaw',
                'postal_code' => '00-191',
            ],
            'items' => [
                [
                    'ean' => '5901234567890',
                    'quantity' => 2,
                    'price' => 49.99,
                ],
            ],
        ];

        $order = MarketplaceOrderData::fromArray($data);

        $this->assertEquals('A-10001', $order->order_id);
        $this->assertEquals('allegro', $order->marketplace);
        $this->assertEquals('Jan Kowalski', $order->customer->name);
        $this->assertCount(1, $order->items);
    }

    /**
     * Verifies customer DTO round-trip conversion to array.
     *
     * @return void
     */
    public function testCustomerDataConversion(): void
    {
        $customerArray = [
            'name' => 'Maria Nowak',
            'email' => 'maria@example.com',
            'street' => 'Zielona 5',
            'city' => 'Krakow',
            'postal_code' => '31-001',
        ];

        $customer = CustomerData::fromArray($customerArray);
        $converted = $customer->toArray();

        $this->assertEquals($customerArray, $converted);
    }
}
