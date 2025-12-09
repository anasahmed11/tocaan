<?php

namespace App\Exceptions;

use Exception;

class PaymentFailedException extends Exception
{
    protected $status;

    public function __construct(string $message = 'Payment failed', int $status = 422)
    {
        parent::__construct($message);
        $this->status = $status;
    }

    public function getStatus(): int
    {
        return $this->status;
    }
}
