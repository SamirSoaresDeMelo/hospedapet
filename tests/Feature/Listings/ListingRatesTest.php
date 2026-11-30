<?php

use App\Enums\BookingStatus;
use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\ListingRate;
use App\Models\Pet;
use App\Models\User;

/**
 * @return array<string, int|null>
 */
function savedRates(Listing $listing): array
{
    return $listing->rates()->get()
        ->mapWithKeys(fn ($rate) => ["{$rate->species->value}.{$rate->size->value}" => $rate->daily_rate_cents])
        ->sortKeys()
        ->all();
}

function smallDogRate(Listing $listing): ListingRate
{
    return $listing->rates()->where(['species' => PetSpecies::Dog, 'size' => PetSize::Small])->sole();
}

it('adds a kind of pet without a daily rate yet (RF-08)', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($listing->host)
        ->postJson(route('listings.pet-types.store', $listing), ['species' => 'cat', 'size' => 'large'])
        ->assertOk()
        ->assertJsonPath('message', __('listings.pets.added'))
        ->assertJsonPath('reload', ['pets', 'pricing', 'publish']);

    expect(savedRates($listing))->toBe(['cat.large' => null, 'dog.small' => 6000]);
});

it('does not add the same kind of pet twice', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($listing->host)
        ->postJson(route('listings.pet-types.store', $listing), ['species' => 'dog', 'size' => 'small'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['species' => __('listings.pets.already_accepted')]);

    expect(savedRates($listing))->toBe(['dog.small' => 6000]);
});

it('refuses an unknown species or size', function (array $payload, string $field) {
    $listing = Listing::factory()->create();

    $this->actingAs($listing->host)
        ->postJson(route('listings.pet-types.store', $listing), $payload)
        ->assertJsonValidationErrors($field);

    expect(savedRates($listing))->toBe(['dog.small' => 6000]);
})->with([
    'no species' => [['size' => 'small'], 'species'],
    'unknown species' => [['species' => 'bird', 'size' => 'small'], 'species'],
    'unknown size' => [['species' => 'dog', 'size' => 'giant'], 'size'],
]);

it('lists the accepted kinds of pet with their daily rates', function () {
    $listing = Listing::factory()->create();
    $listing->rates()->create(['species' => PetSpecies::Cat, 'size' => PetSize::Small, 'daily_rate_cents' => null]);

    $this->actingAs($listing->host)->get(route('listings.section', [$listing, 'pets']))
        ->assertOk()
        ->assertSee('60,00')
        ->assertSee(__('listings.pets.unpriced'));
});

it('removes a kind of pet and stops offering the food to it (RF-09)', function () {
    $listing = Listing::factory()->create();
    $listing->rates()->create(['species' => PetSpecies::Cat, 'size' => PetSize::Small, 'daily_rate_cents' => 5000]);
    $food = $listing->food()->create(['description' => 'Golden', 'daily_price_cents' => 800]);
    $food->compatibilities()->createMany([
        ['species' => PetSpecies::Dog, 'size' => PetSize::Small],
        ['species' => PetSpecies::Cat, 'size' => PetSize::Small],
    ]);

    $this->actingAs($listing->host)
        ->deleteJson(route('listings.pet-types.destroy', [$listing, smallDogRate($listing)]))
        ->assertOk()
        ->assertJsonPath('message', __('listings.pets.removed'));

    expect(savedRates($listing))->toBe(['cat.small' => 5000])
        ->and($food->compatibilities()->get()->map(fn ($item) => "{$item->species->value}.{$item->size->value}")->all())->toBe(['cat.small']);
});

it('keeps a kind of pet used by a confirmed stay ahead (RN-23)', function () {
    $listing = Listing::factory()->create();
    $booking = Booking::factory()->for($listing)->status(BookingStatus::Confirmed)->create();
    $booking->pets()->attach(Pet::factory()->create(['user_id' => $booking->pet_owner_id]));

    $this->actingAs($listing->host)
        ->deleteJson(route('listings.pet-types.destroy', [$listing, smallDogRate($listing)]))
        ->assertJsonValidationErrors('pets');

    expect(savedRates($listing))->toBe(['dog.small' => 6000]);
});

it('removes a kind of pet whose stays are over or were never confirmed', function (BookingStatus $status, int $endsInDays) {
    $listing = Listing::factory()->create();
    $startsAt = now()->addDays($endsInDays - 1);
    $booking = Booking::factory()->for($listing)->status($status)->create(['starts_at' => $startsAt, 'ends_at' => $startsAt->copy()->addDay()]);
    $booking->pets()->attach(Pet::factory()->create(['user_id' => $booking->pet_owner_id]));

    $this->actingAs($listing->host)
        ->deleteJson(route('listings.pet-types.destroy', [$listing, smallDogRate($listing)]))
        ->assertOk();

    expect(savedRates($listing))->toBe([]);
})->with([
    'requested' => [BookingStatus::Requested, 10],
    'completed' => [BookingStatus::Completed, -2],
]);

it('does not remove a kind of pet through another listing', function () {
    $listing = Listing::factory()->create();
    $other = Listing::factory()->create(['user_id' => $listing->user_id]);

    $this->actingAs($listing->host)
        ->delete(route('listings.pet-types.destroy', [$other, smallDogRate($listing)]))
        ->assertNotFound();

    expect(savedRates($listing))->toBe(['dog.small' => 6000]);
});

it('saves the daily rates typed in reais and leaves the blank ones unset (RF-08)', function () {
    $listing = Listing::factory()->create();
    $cat = $listing->rates()->create(['species' => PetSpecies::Cat, 'size' => PetSize::Small, 'daily_rate_cents' => 4000]);
    $large = $listing->rates()->create(['species' => PetSpecies::Dog, 'size' => PetSize::Large, 'daily_rate_cents' => null]);

    $this->actingAs($listing->host)
        ->putJson(route('listings.pricing.update', $listing), [
            'prices' => [smallDogRate($listing)->id => '80,00', $large->id => '1.250,5', $cat->id => ''],
            'offers_food' => '0',
        ])
        ->assertOk()
        ->assertJsonPath('message', __('listings.pricing.saved'));

    expect(savedRates($listing))->toBe(['cat.small' => null, 'dog.large' => 125050, 'dog.small' => 8000]);
});

it('shows the host the price the pet owner sees, with the service fee (RF-08)', function () {
    $listing = Listing::factory()->create();

    // Factory rate: small dog at R$ 60,00, so R$ 63,00 with 5%.
    $this->actingAs($listing->host)->get(route('listings.section', [$listing, 'pricing']))
        ->assertOk()
        ->assertSee('60,00')
        ->assertSee('R$&nbsp;63,00', escape: false);
});

it('refuses a daily rate that is not a positive amount', function (string $typed) {
    $listing = Listing::factory()->create();
    $rate = smallDogRate($listing);

    $this->actingAs($listing->host)
        ->putJson(route('listings.pricing.update', $listing), ['prices' => [$rate->id => $typed], 'offers_food' => '0'])
        ->assertJsonValidationErrors("price_cents.{$rate->id}");

    expect(savedRates($listing))->toBe(['dog.small' => 6000]);
})->with([
    'text' => ['abc'],
    'zero' => ['0,00'],
    'above the maximum' => ['10.000,01'],
]);

it('ignores the rates of another listing', function () {
    $listing = Listing::factory()->create();
    $other = Listing::factory()->create(['user_id' => $listing->user_id]);

    $this->actingAs($listing->host)
        ->putJson(route('listings.pricing.update', $listing), ['prices' => [smallDogRate($other)->id => '1,00'], 'offers_food' => '0'])
        ->assertOk();

    expect(savedRates($other))->toBe(['dog.small' => 6000]);
});

it('lets only the host change the kinds of pet and the rates', function (string $method, string $route, Closure $parameters, array $payload) {
    $listing = Listing::factory()->create();

    $this->actingAs(User::factory()->create())
        ->json($method, route($route, $parameters($listing)), $payload)
        ->assertForbidden();

    expect(savedRates($listing))->toBe(['dog.small' => 6000]);
})->with([
    'add' => ['POST', 'listings.pet-types.store', fn ($listing) => $listing, ['species' => 'cat', 'size' => 'small']],
    'remove' => ['DELETE', 'listings.pet-types.destroy', fn ($listing) => [$listing, smallDogRate($listing)], []],
    'price' => ['PUT', 'listings.pricing.update', fn ($listing) => $listing, ['prices' => [], 'offers_food' => '0']],
]);
