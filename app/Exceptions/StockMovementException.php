<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Error ng StockMovementService. Laging 422 sa API (B9 format).
 * Hal. message "Insufficient stock", errors {"items.0.quantity": ["Only 1 left for SKU-0001 in WH-001"]}
 */
class StockMovementException extends RuntimeException
{
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
