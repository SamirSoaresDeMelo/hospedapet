<?php

use App\Enums\BookingStatus;
use App\Enums\ListingStatus;
use App\Enums\PetSpecies;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\ListingRate;
use App\Models\Message;
use App\Models\Pet;
use App\Models\Review;
use App\Models\User;
use App\Models\WalletEntry;
use App\Services\CapacityService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

it('seeds a demonstration with a booking in every step of the flow (EAP 1.6.2)', function () {
    $this->seed(DemoSeeder::class);

    expect(User::whereIn('email', ['bruno@example.com', 'carol@example.com', 'lucia@example.com', 'marcos@example.com'])->count())->toBe(4);

    foreach (BookingStatus::cases() as $status) {
        if (! in_array($status, [BookingStatus::Declined, BookingStatus::Expired], true)) {
            expect(Booking::where('status', $status)->exists())->toBeTrue("No {$status->value} booking");
        }
    }
});

it('fills the search with a crowd of hosts, pets, reviews and wallet entries', function () {
    $this->seed(DemoSeeder::class);

    expect(Listing::count())->toBe(100)
        ->and(Listing::where('status', ListingStatus::Published)->count())->toBeGreaterThan(85)
        ->and(User::count())->toBeGreaterThan(100)
        ->and(Pet::count())->toBeGreaterThan(100)
        ->and(Review::count())->toBeGreaterThan(100)
        ->and(Message::count())->toBeGreaterThan(0)
        ->and(WalletEntry::whereNotNull('user_id')->count())->toBeGreaterThan(100);

    // Every species has pets and listings that take them.
    foreach (PetSpecies::cases() as $species) {
        expect(Pet::where('species', $species)->exists())->toBeTrue("No {$species->value} pet")
            ->and(ListingRate::where('species', $species)->exists())->toBeTrue("No listing for {$species->value}");
    }

    // RN-01: nobody books the own listing.
    expect(Booking::whereColumn('pet_owner_id', 'host_id')->exists())->toBeFalse();

    // RN-20: every settled booking splits exactly what was paid.
    Booking::whereNotNull('refund_cents')->each(function (Booking $booking): void {
        expect($booking->refund_cents + $booking->payout_cents + $booking->fee_cents)->toBe($booking->price_cents);
    });

    // RN-03: the bookings ahead never exceed the slots.
    $capacity = app(CapacityService::class);
    Booking::with('listing')->whereIn('status', BookingStatus::occupyingSlots())->where('ends_at', '>', now())->each(function (Booking $booking) use ($capacity): void {
        expect($capacity->peakOccupancy($booking->listing, $booking->starts_at, $booking->ends_at))->toBeLessThanOrEqual($booking->listing->capacity);
    });

    foreach (Listing::with('photos')->get() as $listing) {
        Storage::disk('public')->assertExists($listing->photos->pluck('path')->all());
    }
});

it('keeps the demonstration accounts usable with the password "password"', function () {
    $this->seed(DemoSeeder::class);

    $this->post(route('login'), ['email' => 'lucia@example.com', 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticated();

    $this->get(route('bookings.index'))->assertOk()->assertSee('Pague até');
});

it('does not seed twice', function () {
    $this->seed(DemoSeeder::class);
    $users = User::count();

    $this->seed(DemoSeeder::class);

    expect(User::count())->toBe($users);
});

it('leaves the database empty unless the demonstration is asked for', function () {
    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(0)->and(Listing::count())->toBe(0);
});
