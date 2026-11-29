<?php

namespace App\Enums;

/**
 * RN-10: how the pet shop is paid. Neither way goes through the system.
 */
enum PetShopPaymentMethod: string
{
    case Prepaid = 'prepaid';
    case InHand = 'in_hand';

    public function label(): string
    {
        return __("bookings.pet_shop.payment_methods.{$this->value}");
    }
}
