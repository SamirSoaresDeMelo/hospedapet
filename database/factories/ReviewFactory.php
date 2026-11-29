<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A review of a completed stay.
 *
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory()->status(BookingStatus::Completed),
            'listing_id' => fn (array $attributes) => Booking::findOrFail($attributes['booking_id'])->listing_id,
            'host_id' => fn (array $attributes) => Booking::findOrFail($attributes['booking_id'])->host_id,
            'pet_owner_id' => fn (array $attributes) => Booking::findOrFail($attributes['booking_id'])->pet_owner_id,
            'rating' => fake()->numberBetween(1, 5),
            'comment' => fake()->sentence(),
        ];
    }
}
