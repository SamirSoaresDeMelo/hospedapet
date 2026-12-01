<?php

use App\Enums\BookingStatus;
use App\Enums\ListingStatus;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\BookingCancelled;
use App\Notifications\BookingDeclined;
use Illuminate\Support\Facades\Notification;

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

    $this->actingAs($this->host)->get(route('listings.section', [$listing, 'publish']))
        ->assertOk()
        ->assertSee(__('listings.checklist.items.photos'));

    $this->post(route('listings.publish', $listing))
        ->assertSessionHasErrors(['status' => __('listings.checklist.required.photos')]);

    expect($listing->refresh()->status)->toBe(ListingStatus::Draft);
});

it('explains that a daily rate is needed to publish (RF-08)', function () {
    $listing = hostListing($this->host);
    $listing->rates()->update(['daily_rate_cents' => null]);

    $this->actingAs($this->host)->get(route('listings.section', [$listing, 'publish']))
        ->assertOk()
        ->assertSee(__('listings.checklist.items.prices'));

    $this->post(route('listings.publish', $listing))
        ->assertSessionHasErrors(['status' => __('listings.checklist.required.prices')]);

    expect($listing->refresh()->status)->toBe(ListingStatus::Draft);
});

it('explains that the address is needed to publish, showing the progress', function () {
    $listing = hostListing($this->host);
    $listing->update(['city' => null]);

    $this->actingAs($this->host)->get(route('listings.section', [$listing, 'publish']))
        ->assertOk()
        ->assertSee('80%')
        ->assertSee(__('listings.checklist.complete_to_publish'));

    $this->postJson(route('listings.publish', $listing))
        ->assertJsonValidationErrors(['status' => __('listings.checklist.required.address')]);

    expect($listing->refresh()->status)->toBe(ListingStatus::Draft);
});

it('publishes in the background and sends the new status to the editor', function () {
    $listing = hostListing($this->host);

    $this->actingAs($this->host)->postJson(route('listings.publish', $listing))
        ->assertOk()
        ->assertJsonPath('listing.status', ListingStatus::Published->value)
        ->assertJsonPath('listing.checklist.prices', true)
        ->assertJsonPath('reload', ['publish'])
        ->assertJsonPath('redirect', null);
});

it('sends the editor back to the list after archiving in the background', function () {
    $listing = hostListing($this->host, ListingStatus::Paused);

    $this->actingAs($this->host)->postJson(route('listings.archive', $listing))
        ->assertOk()
        ->assertJsonPath('redirect', route('listings.index'));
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

it('closes the open requests when archiving, so none is accepted or paid later (RF-11)', function () {
    Notification::fake();
    $listing = hostListing($this->host, ListingStatus::Published);
    $requested = Booking::factory()->for($listing)->status(BookingStatus::Requested)->create();
    $accepted = Booking::factory()->for($listing)->status(BookingStatus::Accepted)->create();

    $this->actingAs($this->host)->post(route('listings.archive', $listing))->assertSessionHasNoErrors();

    expect($requested->refresh()->status)->toBe(BookingStatus::Declined)
        ->and($accepted->refresh()->status)->toBe(BookingStatus::Cancelled);

    Notification::assertSentTo($requested->petOwner, BookingDeclined::class);
    Notification::assertSentTo($accepted->petOwner, BookingCancelled::class);

    $this->post(route('bookings.accept', $requested))->assertSessionHasErrors();
    $this->actingAs($accepted->petOwner)->post(route('bookings.pay', $accepted))->assertSessionHasErrors();
    expect($accepted->refresh()->status)->toBe(BookingStatus::Cancelled);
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
    $response = $this->actingAs($this->host)->get(route('listings.section', [hostListing($this->host, $status), 'publish']))->assertOk();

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
