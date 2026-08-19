<?php

namespace App\DTO;

readonly class ShipmentData
{
    /**
     * @param string $shipment_id Courier shipment ID.
     * @param string $tracking_number Shipment tracking number.
     */
    public function __construct(
        public string $shipment_id,
        public string $tracking_number,
    ) {}

    /**
     * Creates shipment DTO from courier response payload.
     *
     * @param array<string,mixed> $data Courier response data.
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            shipment_id: $data['shipment_id'] ?? throw new \InvalidArgumentException('Missing shipment_id'),
            tracking_number: $data['tracking_number'] ?? throw new \InvalidArgumentException('Missing tracking_number'),
        );
    }
}