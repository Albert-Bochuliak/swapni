<?php

namespace App\Exceptions;

class MarketplaceApiException extends \Exception
{
    /**
     * @param string $message Human-readable exception message.
     * @param int $code Optional exception code.
     * @param \Throwable|null $previous Previous exception in chain.
     */
    public function __construct(
        string $message = 'Marketplace API error',
        int $code = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    /**
     * Creates timeout-specific marketplace exception.
     *
     * @param string $marketplace Optional marketplace identifier.
     * @return self
     */
    public static function timeout(string $marketplace = ''): self
    {
        return new self('Marketplace API timeout' . ($marketplace ? ' for ' . $marketplace : ''));
    }

    /**
     * Creates exception for malformed marketplace response.
     *
     * @param string $details Additional response diagnostics.
     * @return self
     */
    public static function invalidResponse(string $details = ''): self
    {
        return new self('Invalid marketplace API response' . ($details ? ': ' . $details : ''));
    }
}