<?php

use App\Enums\BookingStatus;
use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\Pet;
use App\Models\User;

/**
 * @return array<string, array<string, string>>
 */
function ratesPayload(array $overrides = []): array
{
    return array_replace_recursive([
        'dog' => ['small' => '', 'medium' => '', 'large' => ''],
        'cat' => ['small' => '', 'medium' => '', 'large' => ''],
    ], $overrides);
}

/**
 * @return array<string, int>
 */
function savedRates(Listing $listing): array
{
    return $listing->rates()->get()
        ->mapWithKeys(fn ($rate) => ["{$rate->species->value}.{$rate->size->value}" => $rate->daily_rate_cents])
        ->sortKeys()
        ->all();
}

it('saves the daily rates typed in reais and drops the blank ones (RF-08)', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($listing->host)
        ->put(route('listings.rates.update', $listing), ['rates' => ratesPayload([
            'dog' => ['medium' => '80,00', 'large' => '1.250,5'],
            'cat' => ['small' => '45'],
        ])])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('listings.edit', $listing));

    expect(savedRates($listing))->toBe(['cat.small' => 4500, 'dog.large' => 125050, 'dog.medium' => 8000]);
});

it('shows the host the price the pet owner sees, with the service fee (RF-08)', function () {
    $listing = Listing::factory()->create();

    // Factory rate: small dog at R$ 60,00, so R$ 63,00 with 5%.
    $this->actingAs($listing->host)->get(route('listings.edit', $listing))
        ->assertOk()
        ->assertSee('60,00')
        ->assertSee('R$&nbsp;63,00', escape: false);
});

it('requires at least one daily rate (RF-08)', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($listing->host)
        ->put(route('listings.rates.update', $listing), ['rates' => ratesPayload()])
        ->assertSessionHasErrors(['rates' => __('listings.rate_manager.at_least_one')]);

    expect(savedRates($listing))->toBe(['dog.small' => 6000]);
});

it('refuses a daily rate that is not a positive amount', function (string $typed) {
    $listing = Listing::factory()->create();

    $this->actingAs($listing->host)
        ->from(route('listings.edit', $listing))
        ->put(route('listings.rates.update', $listing), ['rates' => ratesPayload(['dog' => ['small' => $typed]])])
        ->assertSessionHasErrors('rate_cents.dog.small')
        ->assertRedirect(route('listings.edit', $listing));

    expect(savedRates($listing))->toBe(['dog.small' => 6000]);
})->with([
    'text' => ['abc'],
    'zero' => ['0,00'],
    'above the maximum' => ['10.000,01'],
]);

it('keeps a rate used by a confirmed stay ahead (RN-23)', function () {
    $listing = Listing::factory()->create();
    $booking = Booking::factory()->for($listing)->status(BookingStatus::Confirmed)->create();
    $booking->pets()->attach(Pet::factory()->create(['user_id' => $booking->pet_owner_id]));

    $this->actingAs($listing->host)
        ->put(route('listings.rates.update', $listing), ['rates' => ratesPayload(['cat' => ['small' => '50,00']])])
        ->assertSessionHasErrors('rates');

    expect(savedRates($listing))->toBe(['dog.small' => 6000]);
});

it('removes a rate whose stays are over or were never confirmed', function (BookingStatus $status, int $endsInDays) {
    $listing = Listing::factory()->create();
    $startsAt = now()->addDays($endsInDays - 1);
    $booking = Booking::factory()->for($listing)->status($status)->create(['starts_at' => $startsAt, 'ends_at' => $startsAt->copy()->addDay()]);
    $booking->pets()->attach(Pet::factory()->create(['user_id' => $booking->pet_owner_id]));

    $this->actingAs($listing->host)
        ->put(route('listings.rates.update', $listing), ['rates' => ratesPayload(['cat' => ['small' => '50,00']])])
        ->assertSessionHasNoErrors();

    expect(savedRates($listing))->toBe(['cat.small' => 5000]);
})->with([
    'requested' => [BookingStatus::Requested, 10],
    'completed' => [BookingStatus::Completed, -2],
]);

it('stops offering the food to a combination no longer accepted (RF-09)', function () {
    $listing = Listing::factory()->create();
    $listing->rates()->create(['species' => PetSpecies::Cat, 'size' => PetSize::Small, 'daily_rate_cents' => 5000]);
    $food = $listing->food()->create(['description' => 'Golden', 'daily_price_cents' => 800]);
    $food->compatibilities()->createMany([
        ['species' => PetSpecies::Dog, 'size' => PetSize::Small],
        ['species' => PetSpecies::Cat, 'size' => PetSize::Small],
    ]);

    $this->actingAs($listing->host)
        ->put(route('listings.rates.update', $listing), ['rates' => ratesPayload(['dog' => ['small' => '60,00']])])
        ->assertSessionHasNoErrors();

    expect($food->compatibilities()->get()->map(fn ($item) => "{$item->species->value}.{$item->size->value}")->all())
        ->toBe(['dog.small']);
});

it('lets only the host change the rates', function () {
    $listing = Listing::factory()->create();

    $this->actingAs(User::factory()->create())
        ->put(route('listings.rates.update', $listing), ['rates' => ratesPayload(['dog' => ['small' => '1,00']])])
        ->assertForbidden();

    expect(savedRates($listing))->toBe(['dog.small' => 6000]);
});
