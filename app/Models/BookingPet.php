<?php

namespace App\Models;

use App\Enums\PetSize;
use App\Enums\PetSpecies;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * A pet of a booking, with the values copied at the request (RN-24).
 */
class BookingPet extends Pivot
{
    protected $table = 'booking_pets';

    public $incrementing = true;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'species' => PetSpecies::class,
            'size' => PetSize::class,
            'daily_rate_cents' => 'integer',
            'uses_host_food' => 'boolean',
            'food_daily_price_cents' => 'integer',
        ];
    }
}
