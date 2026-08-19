<?php

namespace App\Exceptions;

class CourierApiException extends \Exception
{
    /**
     * @param string $message Human-readable exception message.
     * @param int $code Optional exception code.
     * @param \Throwable|null $previous Previous exception in chain.
     */
    public function __construct(
        string $message = 'Courier API error',
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
    /**
     * Creates timeout-specific courier exception.
     *
     * @return self
     */
    public static function timeout(): self
    {
        return new self('Courier API timeout');
    }

    /**
     * Creates exception for malformed courier API response.
     *
     * @param string $details Additional response diagnostics.
     * @return self
     */
    public static function invalidResponse(string $details = ''): self
    {
        return new self("Invalid courier API response" . ($details ? ": $details" : ""));
    }

    /**
     * Creates exception when shipment creation for a specific order fails.
     *
     * @param string $orderId External marketplace order ID.
     * @param string $details Optional diagnostic details.
     * @return self
     */
    public static function shipmentCreationFailed(string $orderId, string $details = ''): self
    {
        return new self("Failed to create shipment for order $orderId" . ($details ? ": $details" : ""));
    }
}
