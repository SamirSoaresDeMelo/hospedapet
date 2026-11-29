<?php

use App\Models\Listing;
use App\Models\User;

it('lets only the host manage a listing', function () {
    $listing = Listing::factory()->create();

    expect(User::findOrFail($listing->user_id)->can('manage', $listing))->toBeTrue()
        ->and(User::factory()->create()->can('manage', $listing))->toBeFalse();
});

it('keeps archived listings read only, even for the host (RN-23)', function () {
    $listing = Listing::factory()->archived()->create();

    expect(User::findOrFail($listing->user_id)->can('manage', $listing))->toBeFalse();
});
