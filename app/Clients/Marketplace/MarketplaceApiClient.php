<?php

namespace App\Clients\Marketplace;

use App\Contracts\MarketplaceClientInterface;
use App\DTO\MarketplaceOrderData;
use App\Exceptions\MarketplaceApiException;

class MarketplaceApiClient implements MarketplaceClientInterface
{
    /**
     * @param bool $useMock Enables reading orders from local mock source.
     */
    public function __construct(private bool $useMock = true) {}

    /**
     * Fetches marketplace orders from mock storage or remote API.
     *
     * @return array<int, MarketplaceOrderData> Normalized order DTO list.
     * @throws MarketplaceApiException When source data cannot be fetched or parsed.
     */
    public function fetchOrders(): array
    {
        if ($this->useMock) {
            return $this->fetchMockOrders();
        }

        return $this->fetchFromRemoteApi();
    }

    /**
     * Reads mock orders from JSON file and maps them to DTOs.
     *
     * @return array<int, MarketplaceOrderData> Normalized order DTO list.
     * @throws MarketplaceApiException When mock file is unreadable or invalid.
     */
    private function fetchMockOrders(): array
    {
        $mockFile = (string) env('MARKETPLACE_MOCK_FILE', __DIR__ . '/../../../storage/mock/marketplace_orders.json');

        if (is_file($mockFile)) {
            $json = file_get_contents($mockFile);
            if ($json === false) {
                throw MarketplaceApiException::invalidResponse('Cannot read mock file: ' . $mockFile);
            }

            $data = json_decode($json, true);
            if (!is_array($data)) {
                throw MarketplaceApiException::invalidResponse('Invalid JSON in mock file: ' . $mockFile);
            }

            return array_map(
                fn(array $order) => MarketplaceOrderData::fromArray($order),
                $data
            );
        }

        $fallback = [
            [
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
            ],
        ];

        return array_map(
            fn(array $order) => MarketplaceOrderData::fromArray($order),
            $fallback
        );
    }

    /**
     * Calls remote Marketplace API endpoint and maps response to DTOs.
     *
     * @return array<int, MarketplaceOrderData> Normalized order DTO list.
     * @throws MarketplaceApiException When request fails, times out, or response is invalid.
     */
    private function fetchFromRemoteApi(): array
    {
        $url = rtrim((string) env('MARKETPLACE_API_URL'), '/') . '/orders';
        $token = (string) env('MARKETPLACE_API_TOKEN');

        try {
            $response = @file_get_contents(
                $url,
                false,
                stream_context_create([
                    'http' => [
                        'header' => "Authorization: Bearer $token\r\n",
                        'timeout' => 5,
                    ],
                ])
            );

            if ($response === false) {
                throw MarketplaceApiException::timeout('marketplace');
            }

            $data = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($data)) {
                throw MarketplaceApiException::invalidResponse('Expected array response');
            }

            return array_map(
                fn(array $order) => MarketplaceOrderData::fromArray($order),
                $data
            );
        } catch (MarketplaceApiException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new MarketplaceApiException(
                'Failed to fetch marketplace orders: ' . $e->getMessage(),
                previous: $e
            );
        }
    }
}
