<?php

use App\Models\Listing;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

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
        ->assertSee("pageScroll.set('auth-modal', open)", escape: false);
});

it('leaves the account screens opened by address for the home page when the dimmed page is clicked', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('x-on:click.self="window.location = ', escape: false)
        ->assertSee("pageScroll.set('auth-page', true)", escape: false);
});

it('asks for a new password inside the modal, sending it in the background (RF-02)', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'lucia@example.com']);

    $this->get(route('home'))
        ->assertSee("panel = 'forgot'", escape: false)
        ->assertSee(__('auth.screens.forgot_title'));

    $this->postJson(route('password.email'), ['email' => 'lucia@example.com'])
        ->assertOk()
        ->assertJson(['status' => __('passwords.sent_if_registered')]);

    Notification::assertSentTo($user, ResetPassword::class);
});

it('answers the same whether the e-mail has an account or not (RF-02)', function () {
    Notification::fake();
    User::factory()->create(['email' => 'lucia@example.com']);

    $registered = $this->postJson(route('password.email'), ['email' => 'lucia@example.com'])->assertOk()->json();
    $repeated = $this->postJson(route('password.email'), ['email' => 'lucia@example.com'])->assertOk()->json();
    $unknown = $this->postJson(route('password.email'), ['email' => 'ninguem@example.com'])->assertOk()->json();

    expect($unknown)->toBe($registered)->and($repeated)->toBe($registered);
    Notification::assertSentTimes(ResetPassword::class, 1);
});

it('answers a refused request for a new password with the message of the field', function () {
    $this->postJson(route('password.email'), ['email' => 'nao-e-email'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

it('helps filling the sign up: examples, phone mask and the button enabled only when complete', function () {
    $this->get(route('register'))
        ->assertSee('placeholder="'.__('auth.screens.email_example').'"', escape: false)
        ->assertSee('placeholder="'.__('auth.screens.name_placeholder').'"', escape: false)
        ->assertSee('x-phone-mask', escape: false)
        ->assertSee('x-bind:disabled="! complete"', escape: false)
        // The password fields have their own scope (the eye), so the form reads them by name, not by $refs.
        ->assertSee("namedItem('password_confirmation')", escape: false)
        ->assertDontSee('x-ref="confirmation"', escape: false);
});

it('offers to show what was typed in the password fields', function () {
    $this->get(route('login', ['email' => 'lucia@example.com']))
        ->assertSee(':type="visible ? '."'text'".' : '."'password'".'"', escape: false)
        ->assertSee(__('layout.show_password'));
});
