<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

test('reset password link screen can be rendered', function () {
    $response = $this->get('/forgot-password');

    $response->assertStatus(200);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
        $response = $this->get('/reset-password/'.$notification->token);

        $response->assertStatus(200);

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login', ['email' => $user->email]));

        return true;
    });
});

test('after the reset the sign in opens on the password step, with the confirmation', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'lucia@example.com']);
    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $this->followingRedirects()
            ->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'nova-senha-123',
                'password_confirmation' => 'nova-senha-123',
            ])
            ->assertOk()
            ->assertSee("panel: 'password'", escape: false)
            ->assertSee('value="lucia@example.com"', escape: false)
            ->assertSee(__('passwords.reset'));

        return true;
    });
});

test('the reset e-mail is in portuguese and carries the HospedaPet logo', function () {
    $user = User::factory()->create();
    $mail = (new ResetPassword('token'))->toMail($user);
    $html = (string) $mail->render();

    expect($mail->subject)->toBe('Redefina a sua senha do HospedaPet')
        ->and($html)->toContain(asset('images/brand/hospedapet-icon-text-right-light.png'))
        ->and($html)->toContain('Redefinir senha')
        ->and($html)->not->toContain('Reset Password');
});
