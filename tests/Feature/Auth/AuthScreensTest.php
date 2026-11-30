<?php

use App\Models\User;

it('asks only for the e-mail first (Figma "Entrar ou cadastrar-se")', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee(__('auth.screens.login_title'))
        ->assertSee('name="email"', escape: false)
        ->assertDontSee('name="password"', escape: false);
});

it('asks for the password with the e-mail filled, offering to create an account (RF-02)', function () {
    $this->get(route('login', ['email' => 'lucia@example.com']))
        ->assertOk()
        ->assertSee('value="lucia@example.com"', escape: false)
        ->assertSee('name="password"', escape: false)
        ->assertSee(route('register', ['email' => 'lucia@example.com']));
});

it('shows the same password step whether or not the e-mail has an account', function () {
    User::factory()->create(['email' => 'lucia@example.com']);

    $known = $this->get(route('login', ['email' => 'lucia@example.com']))->getContent();
    $unknown = $this->get(route('login', ['email' => 'outra@example.com']))->getContent();

    expect(str_replace(['outra@example.com', 'outra%40example.com'], ['lucia@example.com', 'lucia%40example.com'], $unknown))->toBe($known);
});

it('goes back to the password step after a failed login', function () {
    User::factory()->create(['email' => 'lucia@example.com']);

    $this->from(route('login', ['email' => 'lucia@example.com']))
        ->post(route('login'), ['email' => 'lucia@example.com', 'password' => 'errada'])
        ->assertRedirect(route('login', ['email' => 'lucia@example.com']));

    $this->get(route('login', ['email' => 'lucia@example.com']))
        ->assertSee(__('auth.failed'))
        ->assertSee('name="password"', escape: false);
});

it('fills the sign up with the e-mail typed in the first step', function () {
    $this->get(route('register', ['email' => 'nova@example.com']))
        ->assertOk()
        ->assertSee(__('auth.screens.register_title'))
        ->assertSee('value="nova@example.com"', escape: false)
        ->assertSee(__('auth.screens.agree_and_continue'));
});

it('shows the address the confirmation was sent to', function () {
    $user = User::factory()->unverified()->create(['email' => 'lucia@example.com']);

    $this->actingAs($user)->get(route('verification.notice'))
        ->assertOk()
        ->assertSee(__('auth.screens.verify_title'))
        ->assertSee('Enviamos um e-mail para lucia@example.com');
});
