<?php

use App\Enums\BookingStatus;
use App\Enums\ListingStatus;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Storage;

it('seeds a demonstration with a booking in every step of the flow (EAP 1.6.2)', function () {
    Storage::fake('public');

    $this->seed(DemoSeeder::class);

    expect(User::pluck('email')->sort()->values()->all())
        ->toBe(['bruno@example.com', 'carol@example.com', 'lucia@example.com', 'marcos@example.com'])
        ->and(Listing::where('status', ListingStatus::Published)->count())->toBe(3)
        ->and(Review::count())->toBe(4);

    foreach ([BookingStatus::Requested, BookingStatus::Accepted, BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed, BookingStatus::Cancelled] as $status) {
        expect(Booking::where('status', $status)->exists())->toBeTrue("No {$status->value} booking");
    }

    // RN-20: every settled booking splits exactly what was paid.
    Booking::whereNotNull('refund_cents')->each(function (Booking $booking): void {
        expect($booking->refund_cents + $booking->payout_cents + $booking->fee_cents)->toBe($booking->price_cents);
    });

    foreach (Listing::with('photos')->get() as $listing) {
        Storage::disk('public')->assertExists($listing->photos->pluck('path')->all());
    }
});

it('keeps the demonstration accounts usable with the password "password"', function () {
    Storage::fake('public');
    $this->seed(DemoSeeder::class);

    $this->post(route('login'), ['email' => 'lucia@example.com', 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticated();

    $this->get(route('bookings.index'))->assertOk()->assertSee('Pague até');
});

it('does not seed twice', function () {
    Storage::fake('public');

    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(User::count())->toBe(4);
});
