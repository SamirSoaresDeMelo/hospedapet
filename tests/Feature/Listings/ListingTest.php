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
    ], $overrides);
}

function addressPayload(array $overrides = []): array
{
    return array_replace([
        'zip_code' => '39400-000',
        'street' => 'Rua das Acácias',
        'street_number' => '120',
        'neighborhood' => 'Centro',
        'city' => 'Montes Claros',
        'state' => 'MG',
    ], $overrides);
}

beforeEach(function () {
    $this->host = User::factory()->create();
});

it('asks visitors to log in', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with(['listings.index', 'listings.create']);

it('opens the editor with only the data step enabled', function () {
    $this->actingAs($this->host)->get(route('listings.create'))
        ->assertOk()
        ->assertSee(__('listings.editor.sections.data'))
        ->assertSee(__('listings.editor.save_first'));
});

it('creates a draft from the title and description and unlocks the other steps (RF-07)', function () {
    $response = $this->actingAs($this->host)->postJson(route('listings.store'), listingPayload());

    $listing = Listing::sole();
    $response->assertCreated()
        ->assertJsonPath('listing.id', $listing->id)
        ->assertJsonPath('listing.status', ListingStatus::Draft->value)
        ->assertJsonPath('edit_url', route('listings.edit', $listing))
        ->assertJsonPath('section_url', route('listings.section', [$listing, '__section__']));

    expect($listing->user_id)->toBe($this->host->id)
        ->and($listing->status)->toBe(ListingStatus::Draft)
        ->and($listing->capacity)->toBe(1)
        ->and($listing->city)->toBeNull();

    $this->get(route('listings.index'))->assertOk()
        ->assertSee('Casa com quintal')
        ->assertSee('Rascunho')
        ->assertSee(__('listings.manage.no_address'));
});

it('refuses invalid listing data next to the field (RNF-02)', function (array $overrides, string $field) {
    $this->actingAs($this->host)
        ->postJson(route('listings.store'), listingPayload($overrides))
        ->assertJsonValidationErrors($field);

    $this->assertDatabaseCount('listings', 0);
})->with([
    'no title' => [['title' => ''], 'title'],
    'title too long' => [['title' => str_repeat('a', 101)], 'title'],
    'no description' => [['description' => ''], 'description'],
]);

it('edits the listing data', function () {
    $listing = Listing::factory()->create(['user_id' => $this->host->id]);

    $this->actingAs($this->host)->get(route('listings.edit', $listing))->assertOk()->assertSee($listing->title);

    $this->putJson(route('listings.update', $listing), listingPayload(['title' => 'Novo título']))
        ->assertOk()
        ->assertJsonPath('listing.title', 'Novo título')
        ->assertJsonPath('reload', ['data', 'publish']);

    expect($listing->refresh()->title)->toBe('Novo título');
});

it('opens the editor on the step asked for', function () {
    $listing = Listing::factory()->create(['user_id' => $this->host->id]);

    $this->actingAs($this->host)->get(route('listings.edit', [$listing, 'tab' => 'address']))
        ->assertOk()
        ->assertSee(__('listings.editor.street_placeholder'));
});

it('loads each step of the editor on its own', function (string $section) {
    $listing = Listing::factory()->create(['user_id' => $this->host->id]);

    $this->actingAs($this->host)->get(route('listings.section', [$listing, $section]))->assertOk();
})->with(['data', 'address', 'pets', 'pricing', 'availability', 'publish']);

it('does not load an unknown step', function () {
    $listing = Listing::factory()->create(['user_id' => $this->host->id]);

    $this->actingAs($this->host)->get(route('listings.section', [$listing, 'secret']))->assertNotFound();
});

it('saves the address, typed with the CEP mask', function () {
    $listing = Listing::factory()->create(['user_id' => $this->host->id]);

    $this->actingAs($this->host)
        ->putJson(route('listings.address.update', $listing), addressPayload())
        ->assertOk()
        ->assertJsonPath('message', __('listings.editor.address_saved'));

    $listing->refresh();
    expect($listing->zip_code)->toBe('39400000')
        ->and($listing->street)->toBe('Rua das Acácias')
        ->and($listing->city)->toBe('Montes Claros')
        ->and($listing->state)->toBe('MG');
});

it('refuses an invalid address next to the field (RNF-02)', function (array $overrides, string $field) {
    $listing = Listing::factory()->create(['user_id' => $this->host->id]);
    $before = $listing->only(array_keys(addressPayload()));

    $this->actingAs($this->host)
        ->putJson(route('listings.address.update', $listing), addressPayload($overrides))
        ->assertJsonValidationErrors($field);

    expect($listing->refresh()->only(array_keys(addressPayload())))->toBe($before);
})->with([
    'short CEP' => [['zip_code' => '39400-00'], 'zip_code'],
    'no street' => [['street' => ''], 'street'],
    'no number' => [['street_number' => ''], 'street_number'],
    'no neighborhood' => [['neighborhood' => ''], 'neighborhood'],
    'no city' => [['city' => ''], 'city'],
    'unknown state' => [['state' => 'XX'], 'state'],
]);

it('saves how many pets the listing hosts at the same time (RN-03)', function () {
    $listing = Listing::factory()->create(['user_id' => $this->host->id, 'capacity' => 2]);

    $this->actingAs($this->host)
        ->putJson(route('listings.capacity.update', $listing), ['capacity' => 4])
        ->assertOk()
        ->assertJsonPath('reload', ['pets', 'publish']);

    expect($listing->refresh()->capacity)->toBe(4);
});

it('refuses a capacity out of range', function (int $capacity) {
    $listing = Listing::factory()->create(['user_id' => $this->host->id, 'capacity' => 2]);

    $this->actingAs($this->host)
        ->putJson(route('listings.capacity.update', $listing), ['capacity' => $capacity])
        ->assertJsonValidationErrors('capacity');

    expect($listing->refresh()->capacity)->toBe(2);
})->with([
    'no capacity' => [0],
    'above the maximum' => [51],
]);

it('shows the confirmed stays as the reason the capacity cannot go lower (RN-23)', function () {
    $listing = Listing::factory()->create(['user_id' => $this->host->id, 'capacity' => 3]);
    Booking::factory()->status(BookingStatus::Confirmed)->withPets(2)->create([
        'listing_id' => $listing->id,
        'starts_at' => now()->addDays(5),
        'ends_at' => now()->addDays(7),
    ]);

    $this->actingAs($this->host)
        ->putJson(route('listings.capacity.update', $listing), ['capacity' => 1])
        ->assertJsonValidationErrors(['capacity' => trans_choice('listings.capacity_below_bookings', 2)]);

    expect($listing->refresh()->capacity)->toBe(3);
});

it('does not let other users or archived listings be changed', function (Closure $listing) {
    $listing = $listing($this->host);

    $this->actingAs($this->host)->get(route('listings.edit', $listing))->assertForbidden();
    $this->get(route('listings.section', [$listing, 'data']))->assertForbidden();
    $this->put(route('listings.update', $listing), listingPayload(['title' => 'Invasão']))->assertForbidden();
    $this->put(route('listings.address.update', $listing), addressPayload(['city' => 'Invasão']))->assertForbidden();
    $this->put(route('listings.capacity.update', $listing), ['capacity' => 7])->assertForbidden();

    $listing->refresh();
    expect($listing->title)->not->toBe('Invasão')
        ->and($listing->city)->not->toBe('Invasão')
        ->and($listing->capacity)->not->toBe(7);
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
