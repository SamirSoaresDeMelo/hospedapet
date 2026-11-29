<?php

namespace App\Models;

use App\Enums\PetShopPaymentMethod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * RN-10: informative only, no amount goes through the system.
 */
#[Fillable(['name', 'address', 'scheduled_at', 'service', 'payment_method'])]
class BookingPetShop extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'payment_method' => PetShopPaymentMethod::class,
        ];
    }
}
