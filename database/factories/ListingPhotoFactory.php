<?php

namespace Database\Factories;

use App\Models\Listing;
use App\Models\ListingPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * The cover photo of a listing. The file itself is not created.
 *
 * @extends Factory<ListingPhoto>
 */
class ListingPhotoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory(),
            'path' => 'listing-photos/'.fake()->uuid().'.jpg',
            'position' => 1,
        ];
    }
}
