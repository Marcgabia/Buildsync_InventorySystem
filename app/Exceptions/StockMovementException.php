<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Error raised by StockMovementService. Always rendered as 422 (B9 format).
 * Example: message "Insufficient stock", errors {"items.0.quantity": ["Only 1 left for SKU-0001 in WH-001"]}
 */
class StockMovementException extends RuntimeException
{
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
