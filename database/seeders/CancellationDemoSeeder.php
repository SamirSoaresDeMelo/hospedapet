<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\ListingStatus;
use App\Enums\WalletEntryType;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Fictitious bookings to try withdrawals, cancellations and interruptions (RNF-03), with the
 * amounts of the ERS example (V = R$ 450,00 and P = R$ 472,50 for 72 hours).
 *
 * Every run creates a new set, since a booking can only be cancelled once:
 * php artisan db:seed --class=CancellationDemoSeeder
 * Accounts busca.tutor@example.com and busca.anfitriao@example.com, password "password".
 */
class CancellationDemoSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $host = $this->account('busca.anfitriao@example.com', 'Anfitrião de Demonstração', '38900000000');
        $petOwner = $this->account('busca.tutor@example.com', 'Tutor de Demonstração', '38900000001');
        $pets = collect(['Pet de demonstração 1', 'Pet de demonstração 2'])->map(
            fn (string $name) => $petOwner->pets()->firstOrCreate(['name' => $name], ['species' => 'dog', 'size' => 'small']),
        );

        // Paused, so that these bookings do not change what the search shows.
        $listing = $host->listings()->where('title', 'Casa de Testes de Reservas')->first();

        if ($listing === null) {
            $listing = new Listing([
                'title' => 'Casa de Testes de Reservas', 'description' => 'Anúncio fictício para demonstração.',
                'zip_code' => '39400000', 'street' => 'Rua Fictícia', 'street_number' => '200',
                'neighborhood' => 'Centro', 'city' => 'Montes Claros', 'state' => 'MG', 'capacity' => 50,
            ]);
            $listing->forceFill(['user_id' => $host->id, 'status' => ListingStatus::Paused])->save();
        }

        $now = now()->startOfMinute();

        foreach ([
            // [status, hours from now until the check in]
            [BookingStatus::Requested, 240],   // A: pet owner gives up
            [BookingStatus::Accepted, 264],    // B: host gives up
            [BookingStatus::Confirmed, 120],   // C: pet owner cancels, full refund
            [BookingStatus::Confirmed, 6],     // D: pet owner cancels late, half refund
            [BookingStatus::Confirmed, 144],   // E: host cancels
            [BookingStatus::InProgress, -24],  // F: pet owner interrupts
            [BookingStatus::InProgress, -24],  // G: host asks, pet owner accepts
            [BookingStatus::InProgress, -24],  // H: host asks, pet owner refuses
        ] as [$status, $hours]) {
            $startsAt = $now->copy()->addHours($hours);
            $booking = new Booking([
                'listing_id' => $listing->id, 'pet_owner_id' => $petOwner->id, 'host_id' => $host->id,
                'starts_at' => $startsAt, 'ends_at' => $startsAt->copy()->addHours(72),
                'base_amount_cents' => 45000, 'price_cents' => 47250, 'service_fee_percent' => 5,
            ]);
            $booking->forceFill(['status' => $status])->save();
            $booking->pets()->attach($pets->pluck('id'));

            if (in_array($status, BookingStatus::occupyingSlots(), true)) {
                $booking->walletEntries()->create(['user_id' => null, 'type' => WalletEntryType::Hold, 'amount_cents' => 47250]);
            }
        }
    }

    private function account(string $email, string $name, string $phone): User
    {
        return User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'phone' => $phone, 'city' => 'Montes Claros', 'neighborhood' => 'Centro', 'password' => 'password'],
        );
    }
}
