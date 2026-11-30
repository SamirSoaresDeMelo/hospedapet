<?php

use App\Models\Listing;

it('offers in the header the cities with published listings', function () {
    Listing::factory()->create(['city' => 'Montes Claros']);
    Listing::factory()->create(['city' => 'Pirapora']);
    Listing::factory()->paused()->create(['city' => 'Janaúba']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee(__('search.bar.where_short'))
        ->assertSee("chooseCity('Montes Claros')", escape: false)
        ->assertSee("chooseCity('Pirapora')", escape: false)
        ->assertDontSee('Janaúba');
});

it('shows in the bar what is being searched and sends the days as moments at noon', function () {
    $this->get(route('listings.search', ['city' => 'Montes Claros', 'species' => 'cat', 'starts_at' => '2027-01-10T12:00', 'ends_at' => '2027-01-12T12:00']))
        ->assertOk()
        ->assertSee('name="city"', escape: false)
        ->assertSee('value="Montes Claros"', escape: false)
        ->assertSee('value="2027-01-10T12:00"', escape: false)
        ->assertSee('value="2027-01-12T12:00"', escape: false)
        // The calendar opens on the chosen month, with the days marked.
        ->assertSee('2027-01', escape: false);
});

it('keeps the other filters when searching again from the results', function () {
    $this->get(route('listings.search', ['size' => 'large', 'host_food' => 1, 'city' => 'Pirapora']))
        ->assertSee('<input type="hidden" name="size" value="large">', escape: false)
        ->assertSee('<input type="hidden" name="host_food" value="1">', escape: false);

    $this->get(route('home'))->assertDontSee('<input type="hidden" name="size"', escape: false);
});

it('finds the listings by the period chosen in the calendar', function () {
    $listing = Listing::factory()->create(['title' => 'Casa livre']);
    $listing->unavailablePeriods()->create(['starts_at' => now()->addDays(20), 'ends_at' => now()->addDays(25)]);
    Listing::factory()->create(['title' => 'Casa disponível']);
    $day = fn (int $offset) => now()->addDays($offset)->format('Y-m-d').'T12:00';

    $this->get(route('listings.search', ['starts_at' => $day(21), 'ends_at' => $day(23)]))
        ->assertOk()
        ->assertSee('Casa disponível')
        ->assertDontSee('Casa livre');
});
