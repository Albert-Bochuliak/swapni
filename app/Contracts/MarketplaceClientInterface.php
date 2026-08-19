<?php

namespace App\Contracts;

use App\DTO\MarketplaceOrderData;

interface MarketplaceClientInterface
{
    /**
     * Fetch orders from the marketplace API.
     *
     * @return array<int, MarketplaceOrderData>
     * @throws \App\Exceptions\MarketplaceApiException
     */
    public function fetchOrders(): array;
}
