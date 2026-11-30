<?php

use App\Models\User;

test('every page has the hospedapet icon and the same tab title', function (string $page) {
    $this->actingAs(User::factory()->create())
        ->get($page)
        ->assertOk()
        ->assertSee('<title>HospedaPet</title>', escape: false)
        ->assertSee(asset('favicon.ico'));
})->with(['/', '/profile', '/search']);

test('the favicon is not empty', function () {
    expect(filesize(public_path('favicon.ico')))->toBeGreaterThan(0);
});
