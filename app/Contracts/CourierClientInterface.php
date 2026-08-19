<?php

namespace App\Contracts;

use App\DTO\ShipmentData;
use App\DTO\ShipmentRequestData;

interface CourierClientInterface
{
    /**
     * Create a shipment in the courier system.
     *
     * @throws \App\Exceptions\CourierApiException
     */
    public function createShipment(ShipmentRequestData $request): ShipmentData;
}
