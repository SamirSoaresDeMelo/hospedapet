<?php

use App\Models\User;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'phone' => '(38) 99999-0000',
        'city' => 'Montes Claros',
        'neighborhood' => 'Centro',
        'terms' => '1',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('profile.edit'));

    $this->get(route('profile.edit'))->assertSee(__('profile.welcome_text'));

    $user = User::sole();
    expect($user->phone)->toBe('38999990000')
        ->and($user->consents()->pluck('document')->sort()->values()->all())->toBe(['privacy', 'terms']);
});

test('registration is refused without consent', function () {
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'phone' => '38999990000',
        'city' => 'Montes Claros',
        'neighborhood' => 'Centro',
    ])->assertSessionHasErrors('terms');

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
});
