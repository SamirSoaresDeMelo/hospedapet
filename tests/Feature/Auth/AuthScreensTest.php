<?php

use App\Models\Listing;
use App\Models\User;

it('opens the sign in modal over the home page at the sign in address', function () {
    Listing::factory()->create(['title' => 'Casa ao fundo']);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Casa ao fundo')
        ->assertSee(__('auth.screens.login_title'))
        ->assertSee('open: true', escape: false)
        ->assertSee("panel: 'email'", escape: false);
});

it('opens on the password step when the e-mail comes in the address (RF-02)', function () {
    $this->get(route('login', ['email' => 'lucia@example.com']))
        ->assertOk()
        ->assertSee("panel: 'password'", escape: false)
        ->assertSee('value="lucia@example.com"', escape: false);
});

it('opens on the sign up step at the sign up address', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertSee("panel: 'register'", escape: false)
        ->assertSee(__('auth.screens.agree_and_continue'));
});

it('keeps the modal in every page for visitors, closed, and out of the pages of signed in users', function () {
    $listing = Listing::factory()->create();

    $this->get(route('listings.show', $listing))
        ->assertSee(route('login'))
        ->assertSee('open: false', escape: false)
        ->assertSee("\$dispatch('open-auth', 'email')", escape: false);

    $this->actingAs(User::factory()->create())->get(route('listings.show', $listing))
        ->assertDontSee(__('auth.screens.agree_and_continue'));
});

it('reopens the modal on the password step, on the same page, after a refused sign in', function () {
    $listing = Listing::factory()->create();
    User::factory()->create(['email' => 'lucia@example.com']);

    $this->from(route('listings.show', $listing))
        ->post(route('login'), ['email' => 'lucia@example.com', 'password' => 'errada', '_auth_panel' => 'password'])
        ->assertRedirect(route('listings.show', $listing));

    $this->get(route('listings.show', $listing))
        ->assertSee('open: true', escape: false)
        ->assertSee("panel: 'password'", escape: false)
        ->assertSee(__('auth.failed'));
});

it('returns to the page where the modal was opened after signing in', function () {
    $listing = Listing::factory()->create();
    $user = User::factory()->create();

    $this->from(route('listings.show', $listing))
        ->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('listings.show', $listing));
});

it('shows the same steps whether or not the e-mail has an account', function () {
    User::factory()->create(['email' => 'lucia@example.com']);

    $known = $this->get(route('login', ['email' => 'lucia@example.com']))->getContent();
    $unknown = $this->get(route('login', ['email' => 'outra@example.com']))->getContent();

    expect(str_replace(['outra@example.com', 'outra%40example.com'], ['lucia@example.com', 'lucia%40example.com'], $unknown))->toBe($known);
});

it('shows the address the confirmation was sent to, over the home page', function () {
    $user = User::factory()->unverified()->create(['email' => 'lucia@example.com']);

    $this->actingAs($user)->get(route('verification.notice'))
        ->assertOk()
        ->assertSee(__('home.places'))
        ->assertSee(__('auth.screens.verify_title'))
        ->assertSee('Enviamos um e-mail para lucia@example.com');
});

it('closes the sign in modal by clicking the dimmed page and locks the page scroll while open', function () {
    $this->get(route('home'))
        ->assertSee("x-on:click.self=\"\$dispatch('close-auth')\"", escape: false)
        ->assertSee('x-on:close-auth="open = false"', escape: false)
        ->assertSee("document.documentElement.classList.toggle('overflow-hidden', open)", escape: false);
});

it('leaves the account screens opened by address for the home page when the dimmed page is clicked', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('x-on:click.self="window.location = ', escape: false)
        ->assertSee("document.documentElement.classList.add('overflow-hidden')", escape: false);
});
