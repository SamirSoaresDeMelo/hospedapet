<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Listing;

it('hides listings whose confirmed stays leave no room (RF-12, RN-03)', function () {
    $this->freezeTime();
    $listing = Listing::factory()->create(['title' => 'Quase Lotada', 'capacity' => 2]);
    $booking = Booking::factory()->status(BookingStatus::Confirmed)->withPets(1)->create(['listing_id' => $listing->id]);
    $period = [
        'starts_at' => $booking->starts_at->format('Y-m-d\TH:i'),
        'ends_at' => $booking->ends_at->format('Y-m-d\TH:i'),
    ];
    $after = [
        'starts_at' => $booking->ends_at->format('Y-m-d\TH:i'),
        'ends_at' => $booking->ends_at->addDay()->format('Y-m-d\TH:i'),
    ];

    $this->get(route('listings.search', [...$period, 'pets' => 1]))->assertSee('Quase Lotada');
    $this->get(route('listings.search', [...$period, 'pets' => 2]))->assertDontSee('Quase Lotada');
    $this->get(route('listings.search', [...$after, 'pets' => 2]))->assertSee('Quase Lotada');
    $this->get(route('listings.search', ['pets' => 2]))->assertSee('Quase Lotada');
});
