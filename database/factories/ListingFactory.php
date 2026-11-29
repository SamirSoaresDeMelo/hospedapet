<?php

namespace Database\Factories;

use App\Enums\ListingStatus;
use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Models\Listing;
use App\Models\ListingPhoto;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A published listing with one rate (small dog, R$ 60,00) and fictitious data.
 *
 * @extends Factory<Listing>
 */
class ListingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => 'Casa com quintal '.fake()->unique()->numberBetween(1, 99999),
            'description' => fake()->sentence(12),
            'zip_code' => '39400000',
            'street' => 'Rua das Acácias',
            'street_number' => (string) fake()->numberBetween(1, 999),
            'neighborhood' => 'Centro',
            'city' => 'Montes Claros',
            'state' => 'MG',
            'capacity' => 2,
            'status' => ListingStatus::Published,
            'published_at' => now(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Listing $listing): void {
            $listing->rates()->create([
                'species' => PetSpecies::Dog,
                'size' => PetSize::Small,
                'daily_rate_cents' => 6000,
            ]);
        });
    }

    public function draft(): static
    {
        return $this->state(['status' => ListingStatus::Draft, 'published_at' => null]);
    }

    public function paused(): static
    {
        return $this->state(['status' => ListingStatus::Paused]);
    }

    public function archived(): static
    {
        return $this->state(['status' => ListingStatus::Archived, 'archived_at' => now()]);
    }

    /**
     * Photo rows in positions 1 to $count, without files.
     */
    public function withPhotos(int $count = 1): static
    {
        return $this->afterCreating(function (Listing $listing) use ($count): void {
            foreach (range(1, $count) as $position) {
                ListingPhoto::factory()->for($listing)->create(['position' => $position]);
            }
        });
    }
}
