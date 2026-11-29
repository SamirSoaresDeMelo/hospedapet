<?php

use App\Enums\BookingStatus;
use App\Enums\ListingStatus;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\User;

function listingPayload(array $overrides = []): array
{
    return array_replace([
        'title' => 'Casa com quintal',
        'description' => 'Quintal gramado e passeios diários.',
        'zip_code' => '39400-000',
        'street' => 'Rua das Acácias',
        'street_number' => '120',
        'neighborhood' => 'Centro',
        'city' => 'Montes Claros',
        'state' => 'MG',
        'capacity' => 3,
    ], $overrides);
}

beforeEach(function () {
    $this->host = User::factory()->create();
});

it('asks visitors to log in', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with(['listings.index', 'listings.create']);

it('creates a listing as a draft and opens it for photos (RF-07)', function () {
    $response = $this->actingAs($this->host)->post(route('listings.store'), listingPayload());

    $listing = Listing::sole();
    $response->assertSessionHasNoErrors()->assertRedirect(route('listings.edit', $listing));

    expect($listing->user_id)->toBe($this->host->id)
        ->and($listing->status)->toBe(ListingStatus::Draft)
        ->and($listing->zip_code)->toBe('39400000')
        ->and($listing->capacity)->toBe(3);

    $this->get(route('listings.index'))->assertOk()->assertSee('Casa com quintal')->assertSee('Rascunho');
});

it('refuses invalid listing data next to the field (RNF-02)', function (array $overrides, string $field) {
    $this->actingAs($this->host)
        ->post(route('listings.store'), listingPayload($overrides))
        ->assertSessionHasErrors($field);

    $this->assertDatabaseCount('listings', 0);
})->with([
    'no title' => [['title' => ''], 'title'],
    'title too long' => [['title' => str_repeat('a', 101)], 'title'],
    'no description' => [['description' => ''], 'description'],
    'short CEP' => [['zip_code' => '39400-00'], 'zip_code'],
    'no street' => [['street' => ''], 'street'],
    'no number' => [['street_number' => ''], 'street_number'],
    'no neighborhood' => [['neighborhood' => ''], 'neighborhood'],
    'no city' => [['city' => ''], 'city'],
    'unknown state' => [['state' => 'XX'], 'state'],
    'no capacity' => [['capacity' => 0], 'capacity'],
    'capacity above the maximum' => [['capacity' => 51], 'capacity'],
]);

it('edits the listing data', function () {
    $listing = Listing::factory()->create(['user_id' => $this->host->id]);

    $this->actingAs($this->host)->get(route('listings.edit', $listing))->assertOk()->assertSee($listing->title);

    $this->put(route('listings.update', $listing), listingPayload(['title' => 'Novo título']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('listings.edit', $listing));

    expect($listing->refresh()->title)->toBe('Novo título');
});

it('shows the confirmed stays as the reason the capacity cannot go lower (RN-23)', function () {
    $listing = Listing::factory()->create(['user_id' => $this->host->id, 'capacity' => 3]);
    Booking::factory()->status(BookingStatus::Confirmed)->withPets(2)->create([
        'listing_id' => $listing->id,
        'starts_at' => now()->addDays(5),
        'ends_at' => now()->addDays(7),
    ]);

    $this->actingAs($this->host)
        ->put(route('listings.update', $listing), listingPayload(['capacity' => 1]))
        ->assertSessionHasErrors(['capacity' => trans_choice('listings.capacity_below_bookings', 2)]);

    expect($listing->refresh()->capacity)->toBe(3);
});

it('does not let other users or archived listings be changed', function (Closure $listing) {
    $listing = $listing($this->host);

    $this->actingAs($this->host)->get(route('listings.edit', $listing))->assertForbidden();
    $this->put(route('listings.update', $listing), listingPayload(['title' => 'Invasão']))->assertForbidden();

    expect($listing->refresh()->title)->not->toBe('Invasão');
})->with([
    'listing of another host' => [fn () => Listing::factory()->create()],
    'archived listing' => [fn (User $host) => Listing::factory()->archived()->create(['user_id' => $host->id])],
]);

it('lists only the host listings, archived ones without the edit link', function () {
    Listing::factory()->archived()->create(['user_id' => $this->host->id, 'title' => 'Casa antiga']);
    Listing::factory()->create(['title' => 'De outra pessoa']);

    $this->actingAs($this->host)->get(route('listings.index'))
        ->assertOk()
        ->assertSee('Casa antiga')
        ->assertSee('Arquivado')
        ->assertDontSee('De outra pessoa')
        ->assertDontSee(__('listings.manage.edit_action'));
});
