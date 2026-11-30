<?php

use App\Enums\BookingStatus;
use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\Review;
use Illuminate\Support\Str;

function homeReview(Listing $listing, int $rating): void
{
    $booking = Booking::factory()->for($listing)->status(BookingStatus::Completed)->create();
    Review::factory()->create(['booking_id' => $booking->id, 'rating' => $rating]);
}

it('shows the best rated published listings first', function () {
    $good = Listing::factory()->create(['title' => 'Casa nota quatro']);
    homeReview($good, 4);
    $best = Listing::factory()->create(['title' => 'Casa nota cinco']);
    homeReview($best, 5);
    Listing::factory()->paused()->create(['title' => 'Casa pausada']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder([__('home.popular'), 'Casa nota cinco', 'Casa nota quatro'])
        ->assertSee(route('listings.show', $best))
        ->assertDontSee('Casa pausada');
});

it('shows apart the listings that accept large dogs', function () {
    $large = Listing::factory()->create(['title' => 'Chácara grande']);
    $large->rates()->create(['species' => PetSpecies::Dog, 'size' => PetSize::Large, 'daily_rate_cents' => 9000]);
    Listing::factory()->create(['title' => 'Apartamento pequeno']);

    $response = $this->get(route('home'))->assertOk();

    $section = Str::after($response->getContent(), __('home.large_dogs'));
    expect($section)->toContain('Chácara grande')
        ->and(Str::before($section, __('home.places')))->not->toContain('Apartamento pequeno');
});

it('links the neighborhoods with listings to the search', function () {
    Listing::factory()->count(2)->create(['neighborhood' => 'Ibituruna']);

    $this->get(route('home'))
        ->assertSeeInOrder([__('home.places'), 'Ibituruna', '2 hospedagens'])
        ->assertSee(route('listings.search', ['city' => 'Montes Claros', 'neighborhood' => 'Ibituruna']));
});

it('invites the first host when there is no listing', function () {
    $this->get(route('home'))->assertOk()->assertSee(__('home.empty'));
});
