<?php

namespace App\Models;

use App\Enums\PetSize;
use App\Enums\PetSpecies;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['description', 'daily_price_cents'])]
class ListingFood extends Model
{
    // "Food" is uncountable for the pluralizer, so the table name is explicit.
    protected $table = 'listing_foods';

    public $timestamps = false;

    /**
     * @return HasMany<ListingFoodCompatibility, $this>
     */
    public function compatibilities(): HasMany
    {
        return $this->hasMany(ListingFoodCompatibility::class);
    }

    public function isCompatibleWith(PetSpecies $species, PetSize $size): bool
    {
        return $this->compatibilities->contains(
            fn (ListingFoodCompatibility $item): bool => $item->species === $species && $item->size === $size,
        );
    }

    protected function casts(): array
    {
        return ['daily_price_cents' => 'integer'];
    }
}
