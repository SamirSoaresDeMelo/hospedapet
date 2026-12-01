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

it('removes the private address of every listing and keeps the public part (RF-05, RNF-03)', function () {
    $host = User::factory()->create();
    $published = Listing::factory()->create(['user_id' => $host->id, 'neighborhood' => 'Ibituruna', 'city' => 'Montes Claros']);
    $archived = Listing::factory()->archived()->create(['user_id' => $host->id]);

    $this->actingAs($host)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();

    foreach ([$published->refresh(), $archived->refresh()] as $listing) {
        expect([$listing->street, $listing->street_number, $listing->zip_code])->toBe([null, null, null]);
    }

    expect([$published->neighborhood, $published->city])->toBe(['Ibituruna', 'Montes Claros']);
});
