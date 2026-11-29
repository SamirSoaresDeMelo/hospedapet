<?php

use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Models\Listing;
use App\Models\ListingFood;
use App\Models\ListingFoodCompatibility;
use App\Models\ListingRate;
use App\Models\Pet;
use App\Services\PricingService;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

uses(TestCase::class);

/**
 * ERS section 4.3: medium dog at R$ 80,00, small dog at R$ 60,00, food at R$ 10,00 for the medium one.
 */
function pricingListing(): Listing
{
    $listing = new Listing;
    $listing->setRelation('rates', collect([
        new ListingRate(['species' => PetSpecies::Dog, 'size' => PetSize::Medium, 'daily_rate_cents' => 8000]),
        new ListingRate(['species' => PetSpecies::Dog, 'size' => PetSize::Small, 'daily_rate_cents' => 6000]),
    ]));

    $food = new ListingFood(['description' => 'Golden', 'daily_price_cents' => 1000]);
    $food->setRelation('compatibilities', collect([new ListingFoodCompatibility(['species' => PetSpecies::Dog, 'size' => PetSize::Medium])]));
    $listing->setRelation('food', $food);

    return $listing;
}

function pricingPet(PetSize $size, PetSpecies $species = PetSpecies::Dog): Pet
{
    return new Pet(['name' => 'Thor', 'species' => $species, 'size' => $size]);
}

beforeEach(function () {
    $this->startsAt = CarbonImmutable::parse('2026-12-10 10:00');
});

it('prices the example of the ERS: V = R$ 450,00 and P = R$ 472,50 (RN-06, RN-07)', function () {
    $quote = (new PricingService)->quote(pricingListing(), $this->startsAt, $this->startsAt->addHours(72), [
        ['pet' => pricingPet(PetSize::Medium), 'uses_host_food' => true],
        ['pet' => pricingPet(PetSize::Small), 'uses_host_food' => false],
    ]);

    expect($quote->nights)->toBe(3)
        ->and($quote->ratesCents())->toBe(42000)
        ->and($quote->foodCents())->toBe(3000)
        ->and($quote->baseCents())->toBe(45000)
        ->and($quote->priceCents())->toBe(47250)
        ->and($quote->feeCents())->toBe(2250)
        ->and($quote->feePercent)->toBe(5)
        ->and($quote->lines[0]->dailyRateCents)->toBe(8000)
        ->and($quote->lines[0]->foodDailyCents)->toBe(1000)
        ->and($quote->lines[1]->foodDailyCents)->toBe(0);
});

it('counts a night for each started 24 hours, at least one (RN-05)', function (int $minutes, int $nights) {
    expect(PricingService::nights($this->startsAt, $this->startsAt->addMinutes($minutes)))->toBe($nights);
})->with([
    'one hour' => [60, 1],
    'exactly 24 hours' => [24 * 60, 1],
    'one minute more' => [24 * 60 + 1, 2],
    'a week' => [7 * 24 * 60, 7],
]);

it('rounds the price half up (RN-20)', function () {
    $listing = pricingListing();
    $listing->rates->first()->daily_rate_cents = 1010;

    // V = R$ 10,10 → P = 10,605 → R$ 10,61.
    $quote = (new PricingService)->quote($listing, $this->startsAt, $this->startsAt->addHours(5), [
        ['pet' => pricingPet(PetSize::Medium), 'uses_host_food' => false],
    ]);

    expect($quote->priceCents())->toBe(1061);
});

it('refuses a stay longer than 30 nights (RN-05)', function () {
    (new PricingService)->quote(pricingListing(), $this->startsAt, $this->startsAt->addDays(30)->addMinute(), [
        ['pet' => pricingPet(PetSize::Small), 'uses_host_food' => false],
    ]);
})->throws(ValidationException::class, 'A reserva pode ter no máximo 30 diárias.');

it('refuses a pet whose species and size have no rate (RN-04)', function () {
    (new PricingService)->quote(pricingListing(), $this->startsAt, $this->startsAt->addDay(), [
        ['pet' => pricingPet(PetSize::Small, PetSpecies::Cat), 'uses_host_food' => false],
    ]);
})->throws(ValidationException::class, 'Este anúncio não aceita a espécie e o porte de Thor.');

it('refuses the host food for an incompatible pet (RN-08)', function () {
    (new PricingService)->quote(pricingListing(), $this->startsAt, $this->startsAt->addDay(), [
        ['pet' => pricingPet(PetSize::Small), 'uses_host_food' => true],
    ]);
})->throws(ValidationException::class, 'A ração do anfitrião não é compatível com Thor: ele precisa levar a própria ração.');
