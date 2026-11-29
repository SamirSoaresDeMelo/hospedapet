<?php

namespace App\Support;

use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;

/**
 * RF-28: the average grade, with one decimal place, and the number of reviews. Without reviews
 * the screens show "Novo".
 */
final readonly class Reputation
{
    public function __construct(
        public ?float $average,
        public int $count,
    ) {}

    /**
     * @param  Builder<Review>  $reviews
     */
    public static function of(Builder $reviews): self
    {
        $count = (clone $reviews)->count();

        return new self($count === 0 ? null : round((float) (clone $reviews)->avg('rating'), 1), $count);
    }

    public static function ofListing(int $listingId): self
    {
        return self::of(Review::query()->where('listing_id', $listingId));
    }

    public static function ofHost(int $hostId): self
    {
        return self::of(Review::query()->where('host_id', $hostId));
    }

    public function label(): string
    {
        return $this->average === null ? __('listings.new') : number_format($this->average, 1, ',', '');
    }
}
