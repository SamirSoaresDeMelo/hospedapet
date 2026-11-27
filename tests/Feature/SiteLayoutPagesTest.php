<?php

use App\Models\User;

test('the profile page is shown inside the site layout', function () {
    $user = User::factory()->create(['name' => 'Carol Souza']);

    $this->actingAs($user)
        ->get('/profile')
        ->assertOk()
        ->assertSee(__('layout.footer.support'))
        ->assertSee('Carol Souza')
        ->assertDontSee('max-w-7xl');
});
