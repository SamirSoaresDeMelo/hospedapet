<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A requested one day stay. Use withPets() to choose how many slots it takes.
 *
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = now()->addDays(10)->startOfHour();

        return [
            'listing_id' => Listing::factory(),
            'pet_owner_id' => User::factory(),
            'host_id' => fn (array $attributes) => Listing::findOrFail($attributes['listing_id'])->user_id,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addDay(),
            'status' => BookingStatus::Requested,
        ];
    }

    public function withPets(int $count = 1): static
    {
        return $this->afterCreating(function (Booking $booking) use ($count): void {
            $booking->pets()->attach(Pet::factory()->count($count)->create(['user_id' => $booking->pet_owner_id]));
        });
    }

    public function status(BookingStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
