<?php

namespace App\Models;

use App\Enums\PetSize;
use App\Enums\PetSpecies;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['species', 'size', 'daily_rate_cents', 'food_description', 'food_daily_price_cents'])]
class ListingRate extends Model
{
    public $timestamps = false;

    /**
     * A kind of pet whose daily rate is set. Only these are offered to pet owners (RF-08).
     *
     * @param  Builder<ListingRate>  $query
     */
    public function scopePriced(Builder $query): void
    {
        $query->whereNotNull('daily_rate_cents');
    }

    public function isPriced(): bool
    {
        return $this->daily_rate_cents !== null;
    }

    /**
     * RF-09 and RN-08: the host offers food to this kind of pet, for a price per pet per day.
     */
    public function offersFood(): bool
    {
        return $this->food_description !== null && $this->food_daily_price_cents !== null;
    }

    /**
     * @param  Builder<ListingRate>  $query
     */
    public function scopeOfferingFood(Builder $query): void
    {
        $query->whereNotNull('food_description')->whereNotNull('food_daily_price_cents');
    }

    /**
     * @return BelongsTo<Listing, $this>
     */
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    protected function casts(): array
    {
        return [
            'species' => PetSpecies::class,
            'size' => PetSize::class,
            'daily_rate_cents' => 'integer',
            'food_daily_price_cents' => 'integer',
        ];
    }
}
