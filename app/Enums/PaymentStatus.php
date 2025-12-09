<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'Pending';
    case Successful = 'Successful';
    case Failed = 'Failed';

    /**
     * Get a localized label for each PaymentStatus.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Successful => __('Successful'),
            self::Failed => __('Failed'),
        };
    }
}
