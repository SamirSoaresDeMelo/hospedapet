<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;

/**
 * The same account books as a pet owner and receives bookings as a host (RN-01): the screens
 * must say which role the user plays in each booking.
 */
beforeEach(function () {
    $this->user = User::factory()->create(['name' => 'Carol Souza']);

    $this->asked = Booking::factory()->status(BookingStatus::Requested)->create(['pet_owner_id' => $this->user->id]);
    $this->asked->host->forceFill(['name' => 'Bruno Lima'])->save();

    $this->received = Booking::factory()->status(BookingStatus::Confirmed)->create();
    $this->received->listing->forceFill(['user_id' => $this->user->id])->save();
    $this->received->forceFill(['host_id' => $this->user->id])->save();
    $this->received->petOwner->forceFill(['name' => 'Dora Alves'])->save();
});

it('lists the bookings asked as a pet owner apart from those received as a host', function () {
    $this->actingAs($this->user);

    $this->get(route('bookings.index'))
        ->assertOk()
        ->assertSee('Minhas solicitações')
        ->assertSee(route('bookings.show', $this->asked))
        ->assertDontSee(route('bookings.show', $this->received))
        ->assertSeeInOrder(['Anfitrião', 'Bruno Lima']);

    $this->get(route('bookings.received'))
        ->assertOk()
        ->assertSee('Reservas recebidas')
        ->assertSee(route('bookings.show', $this->received))
        ->assertDontSee(route('bookings.show', $this->asked))
        ->assertSeeInOrder(['Tutor', 'Dora Alves']);
});

it('names both parties and the role of the user in the booking', function () {
    $this->actingAs($this->user);

    $this->get(route('bookings.show', $this->asked))
        ->assertSee('Você é o tutor desta reserva')
        ->assertSeeInOrder(['Tutor', 'Carol Souza', '(você)', 'Anfitrião', 'Bruno Lima'])
        ->assertSee('Voltar para minhas solicitações');

    $this->get(route('bookings.show', $this->received))
        ->assertSee('Você é o anfitrião desta reserva')
        ->assertSeeInOrder(['Tutor', 'Dora Alves', 'Anfitrião', 'Carol Souza', '(você)'])
        ->assertSee('Voltar para reservas recebidas');
});

it('shows who is signed in on the menu', function () {
    $this->actingAs($this->user)
        ->get(route('bookings.index'))
        ->assertSeeInOrder(['Conectado como', 'Carol Souza', $this->user->email]);
});

it('switches the tabs in the page, loading only the list of the other tab', function () {
    $this->actingAs($this->user);

    $this->get(route('bookings.index'))
        ->assertOk()
        ->assertSee("show('host')", escape: false)
        ->assertSee(route('bookings.show', $this->asked));

    $this->get(route('bookings.received'), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()
        ->assertDontSee('<html', escape: false)
        ->assertSee(route('bookings.show', $this->received))
        ->assertDontSee(route('bookings.show', $this->asked));
});
