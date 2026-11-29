<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A message of the pet owner. Use fromHost() for one of the host.
 *
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'author_id' => fn (array $attributes) => Booking::findOrFail($attributes['booking_id'])->pet_owner_id,
            'body' => fake()->sentence(),
        ];
    }

    public function fromHost(): static
    {
        return $this->state(['author_id' => fn (array $attributes) => Booking::findOrFail($attributes['booking_id'])->host_id]);
    }
}
