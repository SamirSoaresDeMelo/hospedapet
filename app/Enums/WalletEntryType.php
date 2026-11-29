<?php

namespace App\Enums;

enum WalletEntryType: string
{
    case Hold = 'hold';
    case Refund = 'refund';
    case Payout = 'payout';
    case Fee = 'fee';

    public function label(): string
    {
        return __("bookings.wallet_types.{$this->value}");
    }
}
