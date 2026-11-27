<?php

namespace App\Models;

use App\Enums\PetSize;
use App\Enums\PetSpecies;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['species', 'size', 'daily_rate_cents'])]
class ListingRate extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'species' => PetSpecies::class,
            'size' => PetSize::class,
            'daily_rate_cents' => 'integer',
        ];
    }
}
