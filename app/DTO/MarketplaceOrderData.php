<?php

namespace App\DTO;

readonly class MarketplaceOrderData
{
    /**
     * @param string $order_id External order identifier.
     * @param string $marketplace Marketplace source key.
     * @param CustomerData $customer Normalized customer details.
     * @param array<int, OrderItemData> $items Normalized order items.
     */
    public function __construct(
        public string $order_id,
        public string $marketplace,
        public CustomerData $customer,
        public array $items,
    ) {}

    /**
     * Creates order DTO from marketplace payload.
     *
     * @param array<string,mixed> $data Raw order payload.
     * @return self
     */
    public static function fromArray(array $data): self
    {
        $items = array_map(
            fn(array $item) => OrderItemData::fromArray($item),
            $data['items'] ?? []
        );

        return new self(
            order_id: $data['order_id'] ?? throw new \InvalidArgumentException('Missing order_id'),
            marketplace: $data['marketplace'] ?? throw new \InvalidArgumentException('Missing marketplace'),
            customer: CustomerData::fromArray($data['customer'] ?? []),
            items: $items,
        );
    }
}