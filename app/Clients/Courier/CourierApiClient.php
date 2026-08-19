<?php

namespace App\Clients\Courier;

use App\Contracts\CourierClientInterface;
use App\DTO\ShipmentData;
use App\DTO\ShipmentRequestData;
use App\Exceptions\CourierApiException;

class CourierApiClient implements CourierClientInterface
{
    /**
     * @param bool $useMock Enables local fake shipment creation instead of real HTTP calls.
     */
    public function __construct(private bool $useMock = true) {}

    /**
     * Creates shipment using mock mode or remote courier API.
     *
     * @param ShipmentRequestData $request Normalized shipment payload.
     * @return ShipmentData Created shipment identifiers.
     * @throws CourierApiException When API call fails, times out, or returns invalid response.
     */
    public function createShipment(ShipmentRequestData $request): ShipmentData
    {
        if ($this->useMock) {
            return $this->createMockShipment($request);
        }

        return $this->createRemoteShipment($request);
    }

    /**
     * Generates fake shipment data for local development/testing.
     *
     * @param ShipmentRequestData $request Shipment request DTO.
     * @return ShipmentData Fake shipment response.
     */
    private function createMockShipment(ShipmentRequestData $request): ShipmentData
    {
        $shipmentId = 'SHP-' . substr(hash('sha256', $request->external_order_id), 0, 5);
        $trackingNumber = 'PL' . str_pad((string)rand(100000000, 999999999), 9, '0', STR_PAD_LEFT);

        return new ShipmentData(
            shipment_id: $shipmentId,
            tracking_number: $trackingNumber,
        );
    }

    /**
     * Sends POST /shipments request to courier API.
     *
     * @param ShipmentRequestData $request Shipment request DTO.
     * @return ShipmentData Shipment ID and tracking number from courier response.
     * @throws CourierApiException When request fails, times out, or response is malformed.
     */
    private function createRemoteShipment(ShipmentRequestData $request): ShipmentData
    {
        $url = env('COURIER_API_URL') . '/shipments';
        $token = env('COURIER_API_TOKEN');
        $payload = json_encode($request->toArray());

        try {
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => [
                        "Content-Type: application/json",
                        "Authorization: Bearer $token",
                        "Idempotency-Key: " . $this->generateIdempotencyKey($request->external_order_id),
                    ],
                    'content' => $payload,
                    'timeout' => 5,
                ],
            ]);

            $response = @file_get_contents($url, false, $context);

            if ($response === false) {
                throw CourierApiException::timeout();
            }

            $data = json_decode($response, true, 512, JSON_THROW_ON_ERROR);

            return ShipmentData::fromArray($data);
        } catch (CourierApiException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new CourierApiException(
                'Failed to create shipment: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    /**
     * Builds stable idempotency key for safe courier retries.
     *
     * @param string $orderId External marketplace order ID.
     * @return string Deterministic idempotency key.
     */
    private function generateIdempotencyKey(string $orderId): string
    {
        return hash('sha256', 'shipment-' . $orderId);
    }
}
