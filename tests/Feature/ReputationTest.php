<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\Review;
use App\Models\User;

function reviewOf(Listing $listing, int $rating, ?string $comment = null, string $authorName = 'Lúcia'): Review
{
    $author = User::factory()->create(['name' => $authorName]);
    $booking = Booking::factory()->for($listing)->status(BookingStatus::Completed)->create(['pet_owner_id' => $author->id]);

    return Review::factory()->create(['booking_id' => $booking->id, 'rating' => $rating, 'comment' => $comment]);
}

it('shows the average with one decimal place and the reviews newest first on the listing (RF-13, RF-28)', function () {
    $listing = Listing::factory()->create();
    reviewOf($listing, 5, 'Primeira estadia', 'Ana');
    $this->travel(1)->day();
    reviewOf($listing, 4, 'Segunda estadia', 'Bruno');
    $this->travel(1)->day();
    reviewOf($listing, 4, null, 'Carla');

    // (5 + 4 + 4) / 3 = 4,33 → 4,3
    $this->get(route('listings.show', $listing))
        ->assertOk()
        ->assertSee('4,3')
        ->assertSee('3 avaliações')
        ->assertSeeInOrder(['Carla', 'Bruno', 'Segunda estadia', 'Ana', 'Primeira estadia'])
        ->assertDontSee(__('listings.no_reviews_yet'));
});

it('shows "Novo" for a listing without reviews (RF-28)', function () {
    $listing = Listing::factory()->create();

    $this->get(route('listings.show', $listing))
        ->assertSee(__('listings.new'))
        ->assertSee(__('listings.no_reviews_yet'));
});

it('builds the host reputation from the reviews of all their listings (RF-28)', function () {
    $host = User::factory()->create();
    reviewOf(Listing::factory()->create(['user_id' => $host->id]), 5);
    reviewOf(Listing::factory()->create(['user_id' => $host->id]), 2);

    $this->get(route('users.show', $host))
        ->assertOk()
        ->assertSee('★ 3,5')
        ->assertSee('2 avaliações');
});

it('shows the reputation in the search results', function () {
    $reviewed = Listing::factory()->create(['title' => 'Casa avaliada']);
    reviewOf($reviewed, 5);
    reviewOf($reviewed, 4);
    Listing::factory()->create(['title' => 'Casa nova']);

    $this->get(route('listings.search'))
        ->assertSeeInOrder(['Casa nova', '★ '.__('listings.new')])
        ->assertSeeInOrder(['Casa avaliada', '★ 4,5', '(2)']);
});
