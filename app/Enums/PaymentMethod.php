<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case BankTransfer = 'bank_transfer';
    case Bkash = 'bkash';
    case Nagad = 'nagad';
    case Rocket = 'rocket';
    case Sslcommerz = 'sslcommerz';

    public function label(): string
    {
        return match ($this) {
            self::Cod => 'Cash on Delivery',
            self::BankTransfer => 'Manual Bank Transfer',
            self::Bkash => 'bKash',
            self::Nagad => 'Nagad',
            self::Rocket => 'Rocket',
            self::Sslcommerz => 'SSLCommerz',
        };
    }
}
