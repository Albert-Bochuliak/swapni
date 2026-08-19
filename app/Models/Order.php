<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'marketplace',
        'external_order_id',
        'customer_name',
        'customer_email',
        'customer_street',
        'customer_city',
        'customer_postal_code',
        'status',
        'shipment_id',
        'tracking_number',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    const STATUS_PENDING = 'pending';
    const STATUS_SHIPMENT_CREATED = 'shipment_created';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';

    /**
     * Returns all allowed order statuses.
     *
     * @return array<int, string>
     */
    public static function getValidStatuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_SHIPMENT_CREATED,
            self::STATUS_COMPLETED,
            self::STATUS_FAILED,
        ];
    }

    /**
     * Filters query by marketplace and external order ID.
     *
     * @param mixed $query Eloquent builder instance.
     * @param string $marketplace Marketplace code.
     * @param string $orderId External order identifier.
     * @return mixed
     */
    public function scopeByMarketplaceAndOrderId($query, string $marketplace, string $orderId)
    {
        return $query->where('marketplace', $marketplace)
            ->where('external_order_id', $orderId);
    }

    /**
     * Sets order status to pending.
     *
     * @return void
     */
    public function markAsPending(): void
    {
        $this->status = self::STATUS_PENDING;
        $this->save();
    }

    /**
     * Stores shipment data and marks order as shipment created.
     *
     * @param string $shipmentId Courier shipment identifier.
     * @param string $trackingNumber Courier tracking number.
     * @return void
     */
    public function markAsShipmentCreated(string $shipmentId, string $trackingNumber): void
    {
        $this->shipment_id = $shipmentId;
        $this->tracking_number = $trackingNumber;
        $this->status = self::STATUS_SHIPMENT_CREATED;
        $this->save();
    }

    /**
     * Marks order as completed.
     *
     * @return void
     */
    public function markAsCompleted(): void
    {
        $this->status = self::STATUS_COMPLETED;
        $this->save();
    }

    /**
     * Marks order as failed and stores optional reason.
     *
     * @param string $reason Failure explanation.
     * @return void
     */
    public function markAsFailed(string $reason = ''): void
    {
        $this->status = self::STATUS_FAILED;
        if ($reason) {
            $this->failure_reason = $reason;
        }
        $this->save();
    }
}