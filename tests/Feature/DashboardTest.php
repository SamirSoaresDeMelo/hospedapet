<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;

/**
 * The panel after signing in shows one area for each role of the account (RN-01).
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

it('opens the panel in the site layout with one area for each role', function () {
    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Olá, Carol Souza')
        ->assertSeeInOrder(['Como tutor', 'Solicitações em andamento', 'Como anfitrião', 'Reservas recebidas em andamento'])
        ->assertSee(__('layout.footer.support'));
});
