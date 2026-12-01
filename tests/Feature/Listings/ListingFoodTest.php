<?php

use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Models\Listing;
use App\Models\ListingRate;
use App\Models\User;

/**
 * The food of one kind of pet, as the "Valores" step sends it.
 *
 * @return array<string, mixed>
 */
function foodPayload(ListingRate $rate, array $overrides = []): array
{
    return ['food' => [$rate->id => array_replace([
        'offers' => '1',
        'description' => 'Golden Fórmula Adultos',
        'price' => '8,40',
    ], $overrides)]];
}

/**
 * @return array{0: string|null, 1: int|null}
 */
function savedFood(ListingRate $rate): array
{
    $rate->refresh();

    return [$rate->food_description, $rate->food_daily_price_cents];
}

beforeEach(function () {
    $this->listing = Listing::factory()->create();
    $this->dog = $this->listing->rates()->sole();
    $this->cat = $this->listing->rates()->create(['species' => PetSpecies::Cat, 'size' => PetSize::Small, 'daily_rate_cents' => 5000]);
});

it('offers each kind of pet its own food (RF-09, RN-08)', function () {
    // Keyed by rate id, so the two foods are joined keeping their keys.
    $payload = ['food' => foodPayload($this->dog)['food'] + foodPayload($this->cat, ['description' => 'Whiskas Gatos Adultos', 'price' => '6'])['food']];

    $this->actingAs($this->listing->host)
        ->putJson(route('listings.pricing.update', $this->listing), $payload)
        ->assertOk()
        ->assertJsonPath('message', __('listings.pricing.saved'));

    expect(savedFood($this->dog))->toBe(['Golden Fórmula Adultos', 840])
        ->and(savedFood($this->cat))->toBe(['Whiskas Gatos Adultos', 600]);
});

it('stops offering food to one kind of pet and keeps the others', function () {
    $this->dog->update(['food_description' => 'Golden', 'food_daily_price_cents' => 800]);
    $this->cat->update(['food_description' => 'Whiskas', 'food_daily_price_cents' => 600]);

    $this->actingAs($this->listing->host)
        ->putJson(route('listings.pricing.update', $this->listing), foodPayload($this->dog, ['offers' => '0', 'description' => 'Golden']))
        ->assertOk();

    expect(savedFood($this->dog))->toBe([null, null])
        ->and(savedFood($this->cat))->toBe(['Whiskas', 600]);
});

it('keeps the daily rate when only the food is sent', function () {
    $this->actingAs($this->listing->host)
        ->putJson(route('listings.pricing.update', $this->listing), foodPayload($this->dog))
        ->assertOk();

    expect($this->dog->refresh()->daily_rate_cents)->toBe(6000);
});

it('accepts food at no extra cost', function () {
    $this->actingAs($this->listing->host)
        ->putJson(route('listings.pricing.update', $this->listing), foodPayload($this->dog, ['price' => '0']))
        ->assertOk();

    expect(savedFood($this->dog))->toBe(['Golden Fórmula Adultos', 0]);
});

it('refuses incomplete food data next to the field', function (array $overrides, string $field) {
    $this->actingAs($this->listing->host)
        ->putJson(route('listings.pricing.update', $this->listing), foodPayload($this->dog, $overrides))
        ->assertJsonValidationErrors("food.{$this->dog->id}.{$field}");

    expect(savedFood($this->dog))->toBe([null, null]);
})->with([
    'no description' => [['description' => ''], 'description'],
    'description too long' => [['description' => str_repeat('a', 151)], 'description'],
    'no price' => [['price' => ''], 'price_cents'],
    'price as text' => [['price' => 'grátis'], 'price_cents'],
    'price above the maximum' => [['price' => '10.000,01'], 'price_cents'],
]);

it('shows the food of each kind of pet in the editor', function () {
    $this->dog->update(['food_description' => 'Golden', 'food_daily_price_cents' => 800]);

    $this->actingAs($this->listing->host)->get(route('listings.section', [$this->listing, 'pricing']))
        ->assertOk()
        ->assertSee('value="Golden"', escape: false)
        ->assertSee('x-data="{ offers: true }"', escape: false)
        ->assertSee('x-data="{ offers: false }"', escape: false);
});

it('asks for the kinds of pet before the prices', function () {
    $this->listing->rates()->delete();

    $this->actingAs($this->listing->host)->get(route('listings.section', [$this->listing, 'pricing']))
        ->assertOk()
        ->assertSee(__('listings.pricing.needs_pets'));
});

it('lets only the host change the food', function () {
    $this->actingAs(User::factory()->create())
        ->putJson(route('listings.pricing.update', $this->listing), foodPayload($this->dog))
        ->assertForbidden();

    expect(savedFood($this->dog))->toBe([null, null]);
});
