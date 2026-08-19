<?php

namespace App\Services;

use App\Contracts\CourierClientInterface;
use App\Contracts\MarketplaceClientInterface;
use App\DTO\MarketplaceOrderData;
use App\DTO\ShipmentRequestData;
use App\Exceptions\CourierApiException;
use App\Exceptions\MarketplaceApiException;
use App\Models\Order;


class OrderSyncService
{
    /**
     * @param MarketplaceClientInterface $marketplaceClient Source of external marketplace orders.
     * @param CourierClientInterface $courierClient Gateway for shipment creation.
     */
    public function __construct(
        private MarketplaceClientInterface $marketplaceClient,
        private CourierClientInterface $courierClient,
    ) {}

    /**
     * Runs full synchronization cycle and collects aggregate counters.
     *
     * @return SyncResult Synchronization statistics and exit status.
     */
    public function sync(): SyncResult
    {
        $result = new SyncResult();

        try {
            $marketplaceOrders = $this->marketplaceClient->fetchOrders();
            $result->fetched = count($marketplaceOrders);

            app('log')->info('Fetched orders from marketplace', ['count' => $result->fetched]);

            foreach ($marketplaceOrders as $marketplaceOrder) {
                $this->processOrder($marketplaceOrder, $result);
            }

            app('log')->info('Order synchronization completed', [
                'fetched' => $result->fetched,
                'imported' => $result->imported,
                'skipped' => $result->skipped,
                'failed' => $result->failed,
            ]);
        } catch (MarketplaceApiException $e) {
            $result->failed++;
            app('log')->error('Marketplace API error', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);
        } catch (\Throwable $e) {
            $result->failed++;
            app('log')->error('Unexpected error during sync', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);
        }

        return $result;
    }

    /**
     * Imports one order, skips duplicates, and triggers shipment creation.
     *
     * @param MarketplaceOrderData $marketplaceOrder Normalized external order.
     * @param SyncResult $result Mutable aggregate counters.
     * @return void
     */
    private function processOrder(MarketplaceOrderData $marketplaceOrder, SyncResult $result): void
    {
        try {
            $existing = Order::byMarketplaceAndOrderId(
                $marketplaceOrder->marketplace,
                $marketplaceOrder->order_id
            )->first();

            if ($existing) {
                $result->skipped++;
                app('log')->info('Order skipped (duplicate)', [
                    'marketplace' => $marketplaceOrder->marketplace,
                    'external_order_id' => $marketplaceOrder->order_id,
                    'local_id' => $existing->id,
                ]);
                return;
            }

            $order = Order::create([
                'marketplace' => $marketplaceOrder->marketplace,
                'external_order_id' => $marketplaceOrder->order_id,
                'customer_name' => $marketplaceOrder->customer->name,
                'customer_email' => $marketplaceOrder->customer->email,
                'customer_street' => $marketplaceOrder->customer->street,
                'customer_city' => $marketplaceOrder->customer->city,
                'customer_postal_code' => $marketplaceOrder->customer->postal_code,
                'status' => Order::STATUS_PENDING,
            ]);

            app('log')->info('Order imported', [
                'local_id' => $order->id,
                'marketplace' => $marketplaceOrder->marketplace,
                'external_order_id' => $marketplaceOrder->order_id,
            ]);

            $this->createShipment($order, $marketplaceOrder, $result);

            $result->imported++;
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            $result->skipped++;
            app('log')->warning('Order skipped (unique constraint violation)', [
                'marketplace' => $marketplaceOrder->marketplace,
                'external_order_id' => $marketplaceOrder->order_id,
                'error' => $e->getMessage(),
            ]);
        } catch (\Throwable $e) {
            $result->failed++;
            app('log')->error('Failed to process order', [
                'marketplace' => $marketplaceOrder->marketplace,
                'external_order_id' => $marketplaceOrder->order_id,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Creates shipment for persisted order and updates order state.
     *
     * @param Order $order Persisted order model.
     * @param MarketplaceOrderData $marketplaceOrder Source order DTO.
     * @param SyncResult $result Mutable aggregate counters.
     * @return void
     * @throws CourierApiException Rethrown to mark import as failed at caller level.
     */
    private function createShipment(
        Order $order,
        MarketplaceOrderData $marketplaceOrder,
        SyncResult $result,
    ): void {
        try {
            $shipmentRequest = new ShipmentRequestData(
                external_order_id: $order->external_order_id,
                recipient_name: $marketplaceOrder->customer->name,
                recipient_street: $marketplaceOrder->customer->street,
                recipient_city: $marketplaceOrder->customer->city,
                recipient_postal_code: $marketplaceOrder->customer->postal_code,
            );

            $shipment = $this->courierClient->createShipment($shipmentRequest);

            $order->markAsShipmentCreated(
                $shipment->shipment_id,
                $shipment->tracking_number,
            );

            app('log')->info('Shipment created', [
                'order_id' => $order->id,
                'external_order_id' => $order->external_order_id,
                'shipment_id' => $shipment->shipment_id,
                'tracking_number' => $shipment->tracking_number,
            ]);
        } catch (CourierApiException $e) {
            $order->markAsFailed('Courier API error: ' . $e->getMessage());
            app('log')->error('Courier API error', [
                'order_id' => $order->id,
                'external_order_id' => $order->external_order_id,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);
            throw $e;
        } catch (\Throwable $e) {
            $order->markAsFailed('Unexpected error: ' . $e->getMessage());
            app('log')->error('Unexpected error during shipment creation', [
                'order_id' => $order->id,
                'external_order_id' => $order->external_order_id,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
