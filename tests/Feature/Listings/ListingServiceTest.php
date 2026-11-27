<?php

use App\Enums\BookingStatus;
use App\Enums\ListingStatus;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\User;
use App\Services\ListingService;
use Illuminate\Validation\ValidationException;

function listingFields(array $overrides = []): array
{
    return [
        'title' => 'Casa com quintal',
        'description' => 'Quintal gramado e passeios diários.',
        'zip_code' => '39400000',
        'street' => 'Rua das Acácias',
        'street_number' => '120',
        'neighborhood' => 'Centro',
        'city' => 'Montes Claros',
        'state' => 'MG',
        'capacity' => 3,
        ...$overrides,
    ];
}

function confirmedStay(Listing $listing, int $pets, int $fromDay = 10, int $toDay = 12): Booking
{
    return Booking::factory()->status(BookingStatus::Confirmed)->withPets($pets)->create([
        'listing_id' => $listing->id,
        'starts_at' => now()->addDays($fromDay),
        'ends_at' => now()->addDays($toDay),
    ]);
}

beforeEach(function () {
    // Whole seconds, as the dates come back from the database.
    $this->freezeSecond();
    $this->listings = app(ListingService::class);
});

it('creates a listing as a draft of its host (RF-07)', function () {
    $host = User::factory()->create();

    $listing = $this->listings->create($host, listingFields());

    expect($listing->refresh()->status)->toBe(ListingStatus::Draft)
        ->and($listing->user_id)->toBe($host->id)
        ->and($listing->published_at)->toBeNull()
        ->and($listing->title)->toBe('Casa com quintal');
});

it('updates the listing data', function () {
    $listing = Listing::factory()->create(['capacity' => 2]);

    $this->listings->update($listing, listingFields(['title' => 'Novo título', 'capacity' => 4]));

    expect($listing->title)->toBe('Novo título')
        ->and($listing->capacity)->toBe(4);
});

it('keeps the capacity at or above the pets of future confirmed stays (RN-23)', function (int $capacity, bool $allowed) {
    $listing = Listing::factory()->create(['capacity' => 5]);
    confirmedStay($listing, 2);
    confirmedStay($listing, 1, 11, 13);

    $update = fn () => $this->listings->update($listing, ['capacity' => $capacity]);

    if ($allowed) {
        $update();
        expect($listing->capacity)->toBe($capacity);
    } else {
        expect($update)->toThrow(ValidationException::class)
            ->and($listing->refresh()->capacity)->toBe(5);
    }
})->with([
    'above the stays' => [4, true],
    'equal to the stays' => [3, true],
    'below the stays' => [2, false],
]);

it('ignores finished stays when lowering the capacity', function () {
    $listing = Listing::factory()->create(['capacity' => 5]);
    confirmedStay($listing, 4, -5, -3);

    $this->listings->update($listing, ['capacity' => 1]);

    expect($listing->capacity)->toBe(1);
});
