<?php

namespace App\Models;

use App\Enums\ListingStatus;
use Database\Factories\ListingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['title', 'description', 'zip_code', 'street', 'street_number', 'neighborhood', 'city', 'state', 'capacity'])]
class Listing extends Model
{
    /** @use HasFactory<ListingFactory> */
    use HasFactory;

    protected $attributes = ['status' => 'draft'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<ListingPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(ListingPhoto::class)->orderBy('position');
    }

    /**
     * @return HasMany<ListingRate, $this>
     */
    public function rates(): HasMany
    {
        return $this->hasMany(ListingRate::class);
    }

    /**
     * @return HasOne<ListingFood, $this>
     */
    public function food(): HasOne
    {
        return $this->hasOne(ListingFood::class);
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * @return HasMany<Review, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * @return HasMany<UnavailablePeriod, $this>
     */
    public function unavailablePeriods(): HasMany
    {
        return $this->hasMany(UnavailablePeriod::class);
    }

    protected function casts(): array
    {
        return [
            'status' => ListingStatus::class,
            'published_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }
}
