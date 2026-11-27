<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Fictitious bookings on the listings of SearchDemoSeeder, to see the capacity control in the
 * search (RNF-03). All of them last from 20 to 23 days after the day it runs, at 10:00.
 * Run with: php artisan db:seed --class=CapacityDemoSeeder. Safe to run more than once.
 */
class CapacityDemoSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $this->call(SearchDemoSeeder::class);

        $petOwner = User::firstOrCreate(
            ['email' => 'busca.tutor@example.com'],
            ['name' => 'Tutor de Demonstração', 'phone' => '38900000001', 'city' => 'Montes Claros', 'neighborhood' => 'Centro', 'password' => 'password'],
        );

        if (Booking::where('pet_owner_id', $petOwner->id)->exists()) {
            return;
        }

        // Full: 1 slot, 1 pet confirmed.
        $this->booking($petOwner, 'Cantinho Econômico', 1, BookingStatus::Confirmed);
        // One slot left: 3 slots, 2 pets confirmed.
        $this->booking($petOwner, 'Quintal Amplo', 2, BookingStatus::Confirmed);
        // Still free: accepted but not paid does not hold slots (RN-12).
        $this->booking($petOwner, 'Apartamento dos Gatos', 2, BookingStatus::Accepted);
        // Still free: cancelling releases the slots (RN-03).
        $this->booking($petOwner, 'Chácara de Pirapora', 5, BookingStatus::Cancelled);
    }

    private function booking(User $petOwner, string $title, int $petCount, BookingStatus $status): void
    {
        $listing = Listing::where('title', $title)->firstOrFail();

        $booking = new Booking([
            'listing_id' => $listing->id,
            'pet_owner_id' => $petOwner->id,
            'host_id' => $listing->user_id,
            'starts_at' => now()->addDays(20)->setTime(10, 0),
            'ends_at' => now()->addDays(23)->setTime(10, 0),
        ]);
        $booking->forceFill(['status' => $status])->save();

        foreach (range(1, $petCount) as $number) {
            $booking->pets()->attach($petOwner->pets()->firstOrCreate(
                ['name' => "Pet de demonstração {$number}"],
                ['species' => 'dog', 'size' => 'small'],
            ));
        }
    }
}
