<?php

namespace App\Enums;

/** The two ways to pay the same total. */
enum PaymentType: string
{
    case FULL = 'full_payment';
    case INSTALLMENT = 'installment';

    public function label(): string
    {
        return match ($this) {
            self::FULL => 'Full Payment',
            self::INSTALLMENT => 'Installment',
        };
    }
}
