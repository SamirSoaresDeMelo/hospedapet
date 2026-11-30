<?php

use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Models\Listing;
use App\Models\User;

function foodPayload(array $overrides = []): array
{
    return array_replace([
        'offers_food' => '1',
        'food_description' => 'Golden Fórmula Adultos',
        'food_price' => '8,40',
        'food_compatibilities' => ['dog.small'],
    ], $overrides);
}

/**
 * @return list<string>
 */
function foodCompatibilities(Listing $listing): array
{
    return $listing->food->compatibilities()->get()
        ->map(fn ($item) => "{$item->species->value}.{$item->size->value}")
        ->sort()->values()->all();
}

it('offers food to the combinations the listing accepts (RF-09)', function () {
    $listing = Listing::factory()->create();
    $listing->rates()->create(['species' => PetSpecies::Cat, 'size' => PetSize::Small, 'daily_rate_cents' => 5000]);

    $this->actingAs($listing->host)
        ->put(route('listings.pricing.update', $listing), foodPayload(['food_compatibilities' => ['dog.small', 'cat.small']]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('listings.edit', $listing));

    $listing->refresh();
    expect($listing->food->description)->toBe('Golden Fórmula Adultos')
        ->and($listing->food->daily_price_cents)->toBe(840)
        ->and(foodCompatibilities($listing))->toBe(['cat.small', 'dog.small']);
});

it('replaces the food and its compatibilities when saved again', function () {
    $listing = Listing::factory()->create();
    $listing->rates()->create(['species' => PetSpecies::Dog, 'size' => PetSize::Large, 'daily_rate_cents' => 9000]);
    $this->actingAs($listing->host)->put(route('listings.pricing.update', $listing), foodPayload());

    $this->put(route('listings.pricing.update', $listing), foodPayload([
        'food_description' => 'Premier',
        'food_price' => '0',
        'food_compatibilities' => ['dog.large'],
    ]))->assertSessionHasNoErrors();

    $listing->refresh();
    expect($listing->food->description)->toBe('Premier')
        ->and($listing->food->daily_price_cents)->toBe(0)
        ->and(foodCompatibilities($listing))->toBe(['dog.large']);
});

it('stops offering food', function () {
    $listing = Listing::factory()->create();
    $this->actingAs($listing->host)->put(route('listings.pricing.update', $listing), foodPayload());

    $this->put(route('listings.pricing.update', $listing), ['offers_food' => '0'])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', __('listings.pricing.saved'));

    expect($listing->refresh()->food)->toBeNull();
    $this->assertDatabaseCount('listing_food_compatibilities', 0);
});

it('refuses food for a combination without a daily rate (RF-09)', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($listing->host)
        ->put(route('listings.pricing.update', $listing), foodPayload(['food_compatibilities' => ['cat.large']]))
        ->assertSessionHasErrors(['food_compatibilities' => __('listings.food_manager.not_accepted')]);

    expect($listing->refresh()->food)->toBeNull();
});

it('refuses incomplete food data next to the field', function (array $overrides, string $field) {
    $listing = Listing::factory()->create();

    $this->actingAs($listing->host)
        ->put(route('listings.pricing.update', $listing), foodPayload($overrides))
        ->assertSessionHasErrors($field);

    expect($listing->refresh()->food)->toBeNull();
})->with([
    'no description' => [['food_description' => ''], 'food_description'],
    'no price' => [['food_price' => ''], 'food_price_cents'],
    'price as text' => [['food_price' => 'grátis'], 'food_price_cents'],
    'no compatible combination' => [['food_compatibilities' => []], 'food_compatibilities'],
    'unknown combination' => [['food_compatibilities' => ['bird.small']], 'food_compatibilities.0'],
]);

it('asks for the kinds of pet before the prices', function () {
    $listing = Listing::factory()->create();
    $listing->rates()->delete();

    $this->actingAs($listing->host)->get(route('listings.section', [$listing, 'pricing']))
        ->assertOk()
        ->assertSee(__('listings.pricing.needs_pets'));
});

it('lets only the host change the food', function () {
    $listing = Listing::factory()->create();

    $this->actingAs(User::factory()->create())
        ->put(route('listings.pricing.update', $listing), foodPayload())
        ->assertForbidden();

    expect($listing->refresh()->food)->toBeNull();
});

it('starts the food switch on only when the listing offers food', function (bool $offers) {
    $listing = Listing::factory()->create();

    if ($offers) {
        $this->actingAs($listing->host)->put(route('listings.pricing.update', $listing), foodPayload());
    }

    $this->actingAs($listing->host)->get(route('listings.section', [$listing, 'pricing']))
        ->assertOk()
        ->assertSee('x-data="{ offers: '.($offers ? 'true' : 'false').' }"', escape: false);
})->with(['offering food' => [true], 'not offering food' => [false]]);
