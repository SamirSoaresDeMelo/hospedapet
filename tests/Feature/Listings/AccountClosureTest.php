<?php

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\User;

it('archives the listings when the host closes the account (RF-05)', function () {
    $listing = Listing::factory()->create();

    $this->actingAs(User::findOrFail($listing->user_id))
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();

    expect($listing->refresh()->status)->toBe(ListingStatus::Archived)
        ->and($listing->archived_at)->not->toBeNull();
});
