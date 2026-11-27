<?php

use App\Enums\BookingStatus;
use App\Enums\ListingStatus;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\User;
use App\Services\ListingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

it('adds photos after the others, the first one being the cover (RF-07)', function () {
    Storage::fake('public');
    $listing = Listing::factory()->draft()->create();

    $cover = $this->listings->addPhoto($listing, UploadedFile::fake()->image('frente.jpg'));
    $second = $this->listings->addPhoto($listing, UploadedFile::fake()->image('quintal.jpg'));

    expect($listing->photos()->pluck('id')->all())->toBe([$cover->id, $second->id])
        ->and($cover->position)->toBe(1);
    Storage::disk('public')->assertExists([$cover->path, $second->path]);
});

it('refuses a photo beyond the maximum and leaves no file behind', function () {
    Storage::fake('public');
    $listing = Listing::factory()->withPhotos(config('hospedapet.listing_photos_max'))->create();

    expect(fn () => $this->listings->addPhoto($listing, UploadedFile::fake()->image('extra.jpg')))
        ->toThrow(ValidationException::class)
        ->and($listing->photos()->count())->toBe(10)
        ->and(Storage::disk('public')->allFiles('listing-photos'))->toBe([]);
});

it('removes a photo, closes the gap and deletes the file', function () {
    Storage::fake('public');
    $listing = Listing::factory()->create();
    [$first, $second, $third] = collect(['a', 'b', 'c'])
        ->map(fn (string $name) => $this->listings->addPhoto($listing, UploadedFile::fake()->image("{$name}.jpg")))
        ->all();

    $this->listings->removePhoto($second);

    expect($listing->photos()->pluck('position', 'id')->all())->toBe([$first->id => 1, $third->id => 2]);
    Storage::disk('public')->assertMissing($second->path);
});

it('keeps at least one photo once the listing left the draft status', function (ListingStatus $status, bool $allowed) {
    Storage::fake('public');
    $listing = Listing::factory()->draft()->create();
    $photo = $this->listings->addPhoto($listing, UploadedFile::fake()->image('unica.jpg'));
    $listing->forceFill(['status' => $status])->save();

    $remove = fn () => $this->listings->removePhoto($photo);

    $allowed ? $remove() : expect($remove)->toThrow(ValidationException::class);
    expect($listing->photos()->exists())->toBe(! $allowed);
})->with([
    'draft' => [ListingStatus::Draft, true],
    'published' => [ListingStatus::Published, false],
    'paused' => [ListingStatus::Paused, false],
]);

it('reorders the photos, the new first one becoming the cover', function () {
    $listing = Listing::factory()->withPhotos(3)->create();
    [$first, $second, $third] = $listing->photos()->pluck('id')->all();

    $this->listings->reorderPhotos($listing, [$third, $first, $second]);

    expect($listing->photos()->pluck('id')->all())->toBe([$third, $first, $second]);
});

it('refuses an order that does not list exactly the photos of the listing', function (Closure $order) {
    $listing = Listing::factory()->withPhotos(2)->create();
    $other = Listing::factory()->withPhotos(1)->create();
    $before = $listing->photos()->pluck('id')->all();

    expect(fn () => $this->listings->reorderPhotos($listing, $order($before, $other->photos()->value('id'))))
        ->toThrow(ValidationException::class)
        ->and($listing->photos()->pluck('id')->all())->toBe($before);
})->with([
    'missing a photo' => [fn (array $ids) => [$ids[0]]],
    'repeating a photo' => [fn (array $ids) => [$ids[0], $ids[0]]],
    'with a photo of another listing' => [fn (array $ids, int $foreign) => [$ids[0], $foreign]],
]);
