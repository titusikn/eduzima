<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case BankTransfer = 'bank_transfer';
    case Paystack = 'paystack';
    case Flutterwave = 'flutterwave';
    case Card = 'card';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::BankTransfer => 'Bank transfer',
            self::Paystack => 'Paystack',
            self::Flutterwave => 'Flutterwave',
            self::Card => 'Card',
        };
    }

    public function isOnline(): bool
    {
        return in_array($this, [self::Paystack, self::Flutterwave, self::Card], true);
    }
}
