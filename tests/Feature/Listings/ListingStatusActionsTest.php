<?php

use App\Enums\BookingStatus;
use App\Enums\ListingStatus;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\User;

beforeEach(function () {
    $this->host = User::factory()->create();
});

function hostListing(User $host, ListingStatus $status = ListingStatus::Draft, int $photos = 1): Listing
{
    $factory = match ($status) {
        ListingStatus::Draft => Listing::factory()->draft(),
        ListingStatus::Paused => Listing::factory()->paused(),
        default => Listing::factory(),
    };

    return ($photos > 0 ? $factory->withPhotos($photos) : $factory)->create(['user_id' => $host->id]);
}

it('publishes a draft with a photo (RF-11)', function () {
    $listing = hostListing($this->host);

    $this->actingAs($this->host)->post(route('listings.publish', $listing))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('listings.edit', $listing));

    expect($listing->refresh()->status)->toBe(ListingStatus::Published);
});

it('explains that a photo is needed to publish (RF-07)', function () {
    $listing = hostListing($this->host, photos: 0);

    $this->actingAs($this->host)->get(route('listings.edit', $listing))
        ->assertOk()
        ->assertSee(__('listings.photo_required_to_publish'));

    $this->post(route('listings.publish', $listing))
        ->assertSessionHasErrors(['status' => __('listings.photo_required_to_publish')]);

    expect($listing->refresh()->status)->toBe(ListingStatus::Draft);
});

it('explains that a daily rate is needed to publish (RF-08)', function () {
    $listing = hostListing($this->host);
    $listing->rates()->delete();

    $this->actingAs($this->host)->get(route('listings.edit', $listing))
        ->assertOk()
        ->assertSee(__('listings.rate_required_to_publish'));

    $this->post(route('listings.publish', $listing))
        ->assertSessionHasErrors(['status' => __('listings.rate_required_to_publish')]);

    expect($listing->refresh()->status)->toBe(ListingStatus::Draft);
});

it('pauses a published listing and publishes it again', function () {
    $listing = hostListing($this->host, ListingStatus::Published);

    $this->actingAs($this->host)->post(route('listings.pause', $listing))->assertSessionHasNoErrors();
    expect($listing->refresh()->status)->toBe(ListingStatus::Paused);

    $this->post(route('listings.publish', $listing))->assertSessionHasNoErrors();
    expect($listing->refresh()->status)->toBe(ListingStatus::Published);
});

it('archives a listing and returns to the list (RN-23)', function () {
    $listing = hostListing($this->host, ListingStatus::Paused);

    $this->actingAs($this->host)->post(route('listings.archive', $listing))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('listings.index'));

    expect($listing->refresh()->status)->toBe(ListingStatus::Archived);
});

it('explains why a listing with confirmed stays cannot be archived', function () {
    $listing = hostListing($this->host, ListingStatus::Published);
    Booking::factory()->status(BookingStatus::Confirmed)->withPets()->create([
        'listing_id' => $listing->id,
        'starts_at' => now()->addDays(5),
        'ends_at' => now()->addDays(7),
    ]);

    $this->actingAs($this->host)->post(route('listings.archive', $listing))
        ->assertSessionHasErrors(['status' => __('listings.archive_blocked_by_stays')]);

    expect($listing->refresh()->status)->toBe(ListingStatus::Published);
});

it('offers only the actions allowed from the current status', function (ListingStatus $status, array $offered, array $hidden) {
    $response = $this->actingAs($this->host)->get(route('listings.edit', hostListing($this->host, $status)))->assertOk();

    foreach ($offered as $action) {
        $response->assertSee(__("listings.status_actions.{$action}"));
    }

    foreach ($hidden as $action) {
        $response->assertDontSee(__("listings.status_actions.{$action}"));
    }
})->with([
    'draft' => [ListingStatus::Draft, ['publish'], ['pause', 'archive', 'resume']],
    'published' => [ListingStatus::Published, ['pause', 'archive'], ['resume']],
    'paused' => [ListingStatus::Paused, ['resume', 'archive'], ['pause']],
]);

it('does not let other users change the status', function (string $route) {
    $listing = hostListing(User::factory()->create(), ListingStatus::Published);

    $this->actingAs($this->host)->post(route($route, $listing))->assertForbidden();

    expect($listing->refresh()->status)->toBe(ListingStatus::Published);
})->with(['listings.publish', 'listings.pause', 'listings.archive']);
