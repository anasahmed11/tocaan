<?php

namespace App\Enums;

enum OrderPaymentStatus: string
{
    case Paid = 'Paid';
    case UnPaid = 'UnPaid';

    /**
     * Get a localized label for each OrderPaymentStatus.
     */
    public function label(): string
    {
        return match ($this) {
            self::Paid => __('Paid'),
            self::UnPaid => __('Un Paid'),
        };
    }
}
