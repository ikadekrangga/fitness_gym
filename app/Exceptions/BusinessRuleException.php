<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a request is valid but breaks a business rule
 * (e.g. stock is insufficient, a voucher quota is exhausted).
 *
 * Rendered as an HTTP 422 JSON response by the exception handler,
 * so services never need to know about HTTP.
 */
class BusinessRuleException extends RuntimeException
{
    public function __construct(string $message, private readonly int $status = 422)
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->status;
    }
}
