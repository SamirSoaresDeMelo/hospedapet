<?php

use App\Enums\BookingStatus;
use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\Review;

function resultsListing(string $title, int $rateCents, ?int $rating = null): Listing
{
    $listing = Listing::factory()->create(['title' => $title]);
    $listing->rates()->update(['daily_rate_cents' => $rateCents]);

    if ($rating !== null) {
        $booking = Booking::factory()->for($listing)->status(BookingStatus::Completed)->create();
        Review::factory()->create(['booking_id' => $booking->id, 'rating' => $rating]);
    }

    return $listing;
}

it('orders the results by price or rating', function (string $sort, array $order) {
    resultsListing('Casa média', 6000, 3);
    resultsListing('Casa barata', 3000, 4);
    resultsListing('Casa cara', 9000, 5);

    $this->get(route('listings.search', ['sort' => $sort]))
        ->assertOk()
        ->assertSeeInOrder($order);
})->with([
    'lowest price' => ['price_asc', ['Casa barata', 'Casa média', 'Casa cara']],
    'highest price' => ['price_desc', ['Casa cara', 'Casa média', 'Casa barata']],
    'best rated' => ['rating', ['Casa cara', 'Casa barata', 'Casa média']],
]);

it('orders by the price of the pet searched', function () {
    $cheapForDogs = resultsListing('Barata para cães', 3000);
    $cheapForDogs->rates()->create(['species' => PetSpecies::Cat, 'size' => PetSize::Small, 'daily_rate_cents' => 9000]);
    $cheapForCats = resultsListing('Barata para gatos', 8000);
    $cheapForCats->rates()->create(['species' => PetSpecies::Cat, 'size' => PetSize::Small, 'daily_rate_cents' => 2000]);

    $this->get(route('listings.search', ['sort' => 'price_asc', 'species' => 'cat']))
        ->assertSeeInOrder(['Barata para gatos', 'Barata para cães']);
});

it('refuses an unknown order', function () {
    $this->get(route('listings.search', ['sort' => 'random']))->assertSessionHasErrors('sort');
});

it('shows the filters in a row, highlighting and counting the active ones', function () {
    Listing::factory()->create(['neighborhood' => 'Ibituruna']);

    $this->get(route('listings.search', ['species' => 'dog', 'host_food' => 1]))
        ->assertOk()
        ->assertSeeInOrder([__('search.filters.all'), '2', __('search.filters.price'), 'Cães', __('search.filters.size'), __('search.filters.pets'), 'Ibituruna', __('search.filters.food')])
        ->assertSee(__('search.sort.label'))
        ->assertSee(route('listings.search', ['host_food' => 1]))
        ->assertSee(route('listings.search', ['species' => 'dog']));
});

it('keeps the other filters in each filter form and link', function () {
    $this->get(route('listings.search', ['city' => 'Montes Claros', 'size' => 'large']))
        ->assertSee('<input type="hidden" name="city" value="Montes Claros">', escape: false)
        ->assertSee(route('listings.search', ['city' => 'Montes Claros', 'size' => 'large', 'species' => 'cat']));
});

it('explains an empty search and offers to clear the filters', function () {
    $this->get(route('listings.search', ['species' => 'cat']))
        ->assertSee(__('search.empty_title'))
        ->assertSee(__('search.clear'));
});
