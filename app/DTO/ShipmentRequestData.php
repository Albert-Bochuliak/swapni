<?php

namespace App\DTO;

readonly class ShipmentRequestData
{
    /**
     * @param string $external_order_id External marketplace order ID.
     * @param string $recipient_name Recipient full name.
     * @param string $recipient_street Recipient street line.
     * @param string $recipient_city Recipient city.
     * @param string $recipient_postal_code Recipient postal code.
     */
    public function __construct(
        public string $external_order_id,
        public string $recipient_name,
        public string $recipient_street,
        public string $recipient_city,
        public string $recipient_postal_code,
    ) {}

    /**
     * Converts request DTO to courier API payload format.
     *
     * @return array<string,string>
     */
    public function toArray(): array
    {
        return [
            'external_order_id' => $this->external_order_id,
            'recipient_name' => $this->recipient_name,
            'recipient_street' => $this->recipient_street,
            'recipient_city' => $this->recipient_city,
            'recipient_postal_code' => $this->recipient_postal_code,
        ];
    }
}