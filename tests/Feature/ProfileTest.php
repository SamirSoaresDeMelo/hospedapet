<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    expect($user->fresh()->anonymized_at)->not->toBeNull();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});

test('profile photo can be uploaded, replaced and removed', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $data = ['name' => $user->name, 'email' => $user->email];

    $this->actingAs($user)
        ->patch('/profile', [...$data, 'photo' => UploadedFile::fake()->image('first.jpg')])
        ->assertSessionHasNoErrors();
    $first = $user->refresh()->photo_path;
    Storage::disk('public')->assertExists($first);

    $this->patch('/profile', [...$data, 'photo' => UploadedFile::fake()->image('second.png')]);
    $second = $user->refresh()->photo_path;
    Storage::disk('public')->assertMissing($first);
    Storage::disk('public')->assertExists($second);

    $this->patch('/profile', [...$data, 'remove_photo' => '1']);
    expect($user->refresh()->photo_path)->toBeNull();
    Storage::disk('public')->assertMissing($second);
});

test('deleting the account removes the profile photo', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch('/profile', ['name' => $user->name, 'email' => $user->email, 'photo' => UploadedFile::fake()->image('me.jpg')]);
    $photo = $user->refresh()->photo_path;

    $this->delete('/profile', ['password' => 'password'])->assertRedirect('/');

    expect($user->refresh()->photo_path)->toBeNull();
    Storage::disk('public')->assertMissing($photo);
});

test('only images up to 5 MB are accepted as profile photo', function (Closure $file) {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch('/profile', ['name' => $user->name, 'email' => $user->email, 'photo' => $file()])
        ->assertSessionHasErrors('photo');

    expect($user->refresh()->photo_path)->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
})->with([
    'not an image' => [fn () => UploadedFile::fake()->create('document.pdf', 10, 'application/pdf')],
    'svg' => [fn () => UploadedFile::fake()->create('drawing.svg', 10, 'image/svg+xml')],
    'larger than 5 MB' => [fn () => UploadedFile::fake()->image('big.jpg')->size(5121)],
]);

test('deleting the account anonymizes the personal data and keeps the consents', function () {
    Storage::fake('public');
    $user = User::factory()->create([
        'email' => 'carol@example.com',
        'phone' => '38999990000',
        'city' => 'Montes Claros',
        'neighborhood' => 'Centro',
    ]);
    $user->consents()->create(['document' => 'terms', 'version' => '1.0', 'accepted_at' => now()]);
    $this->actingAs($user)->patch('/profile', [
        'name' => $user->name,
        'email' => $user->email,
        'photo' => UploadedFile::fake()->image('me.jpg'),
    ]);
    $path = $user->refresh()->photo_path;
    DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => 'x', 'created_at' => now()]);

    $this->delete('/profile', ['password' => 'password'])->assertSessionHasNoErrors();

    $closed = User::findOrFail($user->id);
    expect($closed->name)->toBe(__('account.anonymized_name'))
        ->and($closed->email)->toBe("anonymized-{$user->id}@example.invalid")
        ->and($closed->only(['phone', 'city', 'neighborhood', 'photo_path', 'remember_token']))
        ->each->toBeNull();
    $this->assertDatabaseCount('consents', 1);
    $this->assertDatabaseCount('password_reset_tokens', 0);
    Storage::disk('public')->assertMissing($path);
});

test('an anonymized account cannot sign in and has no public profile', function () {
    $user = User::factory()->create(['email' => 'carol@example.com']);
    $this->actingAs($user)->delete('/profile', ['password' => 'password']);

    $this->post('/login', ['email' => 'carol@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->get(route('users.show', $user))->assertNotFound();
});

test('the e-mail of a closed account can be used again', function () {
    $user = User::factory()->create(['email' => 'carol@example.com']);
    $this->actingAs($user)->delete('/profile', ['password' => 'password']);

    $this->post('/register', [
        'name' => 'Carol',
        'email' => 'carol@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'phone' => '38999990000',
        'city' => 'Montes Claros',
        'neighborhood' => 'Centro',
        'terms' => '1',
    ])->assertSessionHasNoErrors();

    $this->assertAuthenticated();
});

test('public profile shows only name, location, photo and reputation', function () {
    $user = User::factory()->create([
        'name' => 'Carol Souza',
        'email' => 'carol@example.com',
        'phone' => '38999990000',
        'city' => 'Montes Claros',
        'neighborhood' => 'Centro',
    ]);

    $this->get(route('users.show', $user))
        ->assertOk()
        ->assertSee('Carol Souza')
        ->assertSee('Centro, Montes Claros')
        ->assertSee(__('listings.new'))
        ->assertDontSee('carol@example.com')
        ->assertDontSee('38999990000');
});

test('a user only changes their own profile', function () {
    $other = User::factory()->create(['name' => 'Other Person']);

    $this->actingAs(User::factory()->create())
        ->patch('/profile', ['id' => $other->id, 'name' => 'Changed', 'email' => 'changed@example.com'])
        ->assertSessionHasNoErrors();

    expect($other->refresh()->name)->toBe('Other Person');
});

test('profile pages require authentication', function () {
    $this->get('/profile')->assertRedirect('/login');
    $this->patch('/profile', [])->assertRedirect('/login');
    $this->delete('/profile', [])->assertRedirect('/login');
});

test('the account cannot be deleted while a booking is open or awaits its release', function (string $role, BookingStatus $status, array $attributes) {
    $booking = Booking::factory()->status($status)->create(['price_cents' => 47250, 'base_amount_cents' => 45000, ...$attributes]);
    $user = $role === 'host' ? $booking->host : $booking->petOwner;

    $this->actingAs($user)
        ->from('/profile')
        ->delete('/profile', ['password' => 'password'])
        ->assertSessionHasErrorsIn('userDeletion', ['password' => __('account.deletion_blocked')])
        ->assertRedirect('/profile');

    expect($user->fresh()->anonymized_at)->toBeNull();
})->with([
    'requested, as pet owner' => ['pet_owner', BookingStatus::Requested, []],
    'confirmed, as host' => ['host', BookingStatus::Confirmed, []],
    'in progress, as pet owner' => ['pet_owner', BookingStatus::InProgress, []],
    'completed without release, as host' => ['host', BookingStatus::Completed, []],
]);

test('the account can be deleted once its bookings are over and released', function () {
    $booking = Booking::factory()->status(BookingStatus::Completed)->create(['price_cents' => 47250, 'released_at' => now()]);

    $this->actingAs($booking->petOwner)
        ->delete('/profile', ['password' => 'password'])
        ->assertRedirect('/');

    expect($booking->petOwner->fresh()->anonymized_at)->not->toBeNull();
});

test('the profile uses the components of the site', function () {
    $user = User::factory()->create(['phone' => '38999990000']);

    $this->actingAs($user)->get('/profile')
        ->assertOk()
        ->assertSee(__('profile.data_title'))
        ->assertSee('photoCropper', escape: false)
        ->assertSee('x-phone-mask', escape: false)
        ->assertSee('value="38999990000"', escape: false)
        ->assertSee("\$dispatch('open-dialog', 'delete-account')", escape: false)
        ->assertDontSee('Profile Information');
});

test('a refused password change shows its errors in the password form', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from('/profile')
        ->put(route('password.update'), ['current_password' => 'errada', 'password' => 'nova-senha-123', 'password_confirmation' => 'nova-senha-123'])
        ->assertSessionHasErrorsIn('updatePassword', 'current_password');

    $this->get('/profile')->assertSee(__('validation.current_password'));
});

test('a refused account deletion reopens its dialog with the reason', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from('/profile')->delete('/profile', ['password' => 'errada']);

    $this->get('/profile')->assertSee('open: true', escape: false);
});
