<?php

namespace Database\Factories;

use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pet>
 */
class PetFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->firstName(),
            'species' => PetSpecies::Dog,
            'size' => PetSize::Small,
        ];
    }
}
