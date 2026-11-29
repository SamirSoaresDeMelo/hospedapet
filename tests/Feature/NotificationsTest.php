<?php

use App\Enums\BookingStatus;
use App\Enums\WalletEntryType;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\Pet;
use App\Models\User;
use App\Notifications\BookingAccepted;
use App\Notifications\BookingCancelled;
use App\Notifications\BookingConfirmed;
use App\Notifications\BookingExpired;
use App\Notifications\BookingRequested;
use App\Notifications\MessageReceived;
use App\Notifications\PaymentReleased;
use App\Notifications\StayCompleted;
use App\Notifications\StayStarted;
use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 1)->setTime(9, 0));
});

function notifiedBooking(BookingStatus $status, array $attributes = []): Booking
{
    return Booking::factory()->status($status)->withPets()->create([
        'starts_at' => '2026-12-10 10:00',
        'ends_at' => '2026-12-13 10:00',
        'response_due_at' => '2026-12-03 09:00',
        'payment_due_at' => '2026-12-02 09:00',
        'base_amount_cents' => 45000,
        'price_cents' => 47250,
        'service_fee_percent' => 5,
        ...$attributes,
    ]);
}

/**
 * @param  class-string  $notification
 * @param  list<string>  $channels
 */
function assertNotified(User $user, string $notification, array $channels): void
{
    Notification::assertSentTo($user, $notification, fn ($sent, array $via) => $via === $channels);
}

it('tells the host about a new request, inside the system and by e-mail (RF-26, RF-30)', function () {
    Notification::fake();
    $listing = Listing::factory()->create();
    $owner = User::factory()->create();
    $pet = Pet::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($owner)->post(route('bookings.request.store', $listing), [
        'starts_at' => '10/12/2026 10:00', 'ends_at' => '11/12/2026 10:00', 'pets' => [$pet->id],
    ])->assertSessionHasNoErrors();

    assertNotified($listing->host, BookingRequested::class, ['database', 'mail']);
    Notification::assertNotSentTo($owner, BookingRequested::class);
});

it('tells the pet owner the request was accepted', function () {
    Notification::fake();
    $booking = notifiedBooking(BookingStatus::Requested);

    $this->actingAs($booking->host)->post(route('bookings.accept', $booking));

    assertNotified($booking->petOwner, BookingAccepted::class, ['database', 'mail']);
});

it('tells both parties about the payment', function () {
    Notification::fake();
    $booking = notifiedBooking(BookingStatus::Accepted);

    $this->actingAs($booking->petOwner)->post(route('bookings.pay', $booking));

    assertNotified($booking->petOwner, BookingConfirmed::class, ['database', 'mail']);
    assertNotified($booking->host, BookingConfirmed::class, ['database', 'mail']);
});

it('mails the amounts of a cancellation to both parties, and only notifies a withdrawal inside the system', function () {
    Notification::fake();
    $paid = notifiedBooking(BookingStatus::Confirmed);
    $paid->walletEntries()->create(['user_id' => null, 'type' => WalletEntryType::Hold, 'amount_cents' => 47250]);
    $unpaid = notifiedBooking(BookingStatus::Requested);

    $this->actingAs($paid->host)->post(route('bookings.cancel', $paid));
    $this->actingAs($unpaid->petOwner)->post(route('bookings.withdraw', $unpaid));

    assertNotified($paid->petOwner, BookingCancelled::class, ['database', 'mail']);
    assertNotified($paid->host, BookingCancelled::class, ['database', 'mail']);
    assertNotified($unpaid->host, BookingCancelled::class, ['database']);
    Notification::assertNotSentTo($unpaid->petOwner, BookingCancelled::class);
});

it('notifies the changes by time made by the system (RF-29)', function () {
    Notification::fake();
    $requested = notifiedBooking(BookingStatus::Requested);
    $confirmed = notifiedBooking(BookingStatus::Confirmed, ['starts_at' => '2026-12-03 10:00', 'ends_at' => '2026-12-04 10:00']);
    $this->travelTo('2026-12-03 10:00');

    $this->artisan('bookings:expire-requests');
    $this->artisan('bookings:start-stays');

    assertNotified($requested->petOwner, BookingExpired::class, ['database', 'mail']);
    assertNotified($requested->host, BookingExpired::class, ['database']);
    assertNotified($confirmed->petOwner, StayStarted::class, ['database', 'mail']);
    assertNotified($confirmed->host, StayStarted::class, ['database', 'mail']);
});

it('reminds the pet owner to confirm the return and tells the host about the release', function () {
    Notification::fake();
    $booking = notifiedBooking(BookingStatus::InProgress, ['starts_at' => '2026-11-28 10:00', 'ends_at' => '2026-12-01 09:00']);
    $booking->walletEntries()->create(['user_id' => null, 'type' => WalletEntryType::Hold, 'amount_cents' => 47250]);

    $this->artisan('bookings:complete-stays');
    $this->actingAs($booking->petOwner)->post(route('bookings.return', $booking));

    assertNotified($booking->petOwner, StayCompleted::class, ['database', 'mail']);
    assertNotified($booking->host, StayCompleted::class, ['database']);
    assertNotified($booking->host, PaymentReleased::class, ['database', 'mail']);
    assertNotified($booking->petOwner, PaymentReleased::class, ['database']);
});

it('notifies a new message only inside the system (RF-30)', function () {
    Notification::fake();
    $booking = notifiedBooking(BookingStatus::Requested);

    $this->actingAs($booking->host)->post(route('bookings.messages.store', $booking), ['body' => 'Olá!']);

    assertNotified($booking->petOwner, MessageReceived::class, ['database']);
    Notification::assertNotSentTo($booking->host, MessageReceived::class);
});

it('keeps the operation and the inside notification when the e-mail fails (RF-30)', function () {
    $this->mock(MailChannel::class)->shouldReceive('send')->andThrow(new RuntimeException('SMTP unreachable'));
    $booking = notifiedBooking(BookingStatus::Requested);

    $this->actingAs($booking->host)
        ->post(route('bookings.accept', $booking))
        ->assertRedirect(route('bookings.show', $booking));

    expect($booking->refresh()->status)->toBe(BookingStatus::Accepted)
        ->and($booking->petOwner->notifications()->count())->toBe(1);
});

it('writes the e-mail in pt-BR with a link to the booking and without the full address (RNF-03)', function () {
    $booking = notifiedBooking(BookingStatus::Confirmed);
    $booking->listing->update(['street' => 'Rua das Acácias']);

    $mail = (new BookingConfirmed($booking))->toMail($booking->petOwner);
    $rendered = (string) $mail->render();

    expect($mail->subject)->toBe("Reserva nº {$booking->id} confirmada")
        ->and($mail->actionUrl)->toBe(route('bookings.show', $booking))
        ->and($rendered)->toContain('Pagamento confirmado!')
        // The HospedaPet theme: the action button in the brand color.
        ->and($rendered)->toContain('#C1633A')
        ->and($rendered)->not->toContain('Rua das Acácias');
});

it('counts the unread notifications in the menu and reads them on the list (RF-26)', function () {
    $booking = notifiedBooking(BookingStatus::Requested);
    $this->actingAs($booking->host)->post(route('bookings.accept', $booking));
    $owner = $booking->petOwner;

    $this->actingAs($owner)->get(route('bookings.index'))->assertSee('1 notificação não lida');

    $this->get(route('notifications.index'))
        ->assertOk()
        ->assertSee("aceitou a sua solicitação para &quot;{$booking->listing->title}&quot;", escape: false)
        ->assertSee(route('bookings.show', $booking));

    expect($owner->unreadNotifications()->count())->toBe(0);
});
