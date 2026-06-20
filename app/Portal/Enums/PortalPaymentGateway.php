<?php

namespace App\Portal\Enums;

enum PortalPaymentGateway: string
{
    case Paystack = 'paystack';
    case Flutterwave = 'flutterwave';
    case Demo = 'demo';

    public function label(): string
    {
        return match ($this) {
            self::Paystack => 'Paystack',
            self::Flutterwave => 'Flutterwave',
            self::Demo => 'Demo checkout',
        };
    }
}
