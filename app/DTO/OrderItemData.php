<?php

namespace App\DTO;

readonly class OrderItemData
{
    /**
     * @param string $ean Product EAN code.
     * @param int $quantity Ordered quantity.
     * @param float $price Unit price.
     */
    public function __construct(
        public string $ean,
        public int $quantity,
        public float $price,
    ) {}

    /**
     * Creates item DTO from raw payload.
     *
     * @param array<string,mixed> $data Raw item payload.
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            ean: $data['ean'] ?? throw new \InvalidArgumentException('Missing EAN'),
            quantity: (int)($data['quantity'] ?? throw new \InvalidArgumentException('Missing quantity')),
            price: (float)($data['price'] ?? throw new \InvalidArgumentException('Missing price')),
        );
    }
}