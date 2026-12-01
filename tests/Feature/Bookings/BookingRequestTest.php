<?php

use App\Enums\BookingStatus;
use App\Enums\PetShopPaymentMethod;
use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\Pet;
use App\Models\User;

/**
 * ERS section 4.3: medium dog at R$ 80,00, small dog at R$ 60,00 and food at R$ 10,00 for the medium one.
 */
function ersListing(array $attributes = []): Listing
{
    $listing = Listing::factory()->create(['capacity' => 2, ...$attributes]);
    $listing->rates()->create([
        'species' => PetSpecies::Dog,
        'size' => PetSize::Medium,
        'daily_rate_cents' => 8000,
        'food_description' => 'Golden',
        'food_daily_price_cents' => 1000,
    ]);

    return $listing;
}

/**
 * @return array<string, mixed>
 */
function requestPayload(Pet $medium, Pet $small, array $overrides = []): array
{
    return array_replace([
        'starts_at' => '10/12/2026 10:00',
        'ends_at' => '13/12/2026 10:00',
        'pets' => [$medium->id, $small->id],
        'food' => [$medium->id => 'host'],
        'medication' => [$medium->id => 'Vermífugo, 1 comprimido às 8h', $small->id => ''],
        'has_pet_shop' => '0',
    ], $overrides);
}

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 1)->setTime(9, 0));
    $this->owner = User::factory()->create();
    $this->medium = Pet::factory()->create(['user_id' => $this->owner->id, 'name' => 'Thor', 'size' => PetSize::Medium]);
    $this->small = Pet::factory()->create(['user_id' => $this->owner->id, 'name' => 'Mel', 'size' => PetSize::Small]);
});

it('asks visitors to log in before requesting', function () {
    $this->get(route('bookings.request.create', ersListing()))->assertRedirect(route('login'));
});

it('shows the summary of the ERS example before sending (RF-14, RN-06, RN-07)', function () {
    $listing = ersListing();

    $this->actingAs($this->owner)
        ->post(route('bookings.request.review', $listing), requestPayload($this->medium, $this->small))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('bookings.request.create', $listing));

    $this->get(route('bookings.request.create', $listing))
        ->assertOk()
        ->assertSeeInOrder(['Thor', 'R$&nbsp;240,00', 'Ração de Thor', 'R$&nbsp;30,00', 'Mel', 'R$&nbsp;180,00'], escape: false)
        ->assertSeeInOrder(['Diárias e ração', 'R$&nbsp;450,00', 'Taxa de serviço (5%)', 'R$&nbsp;22,50', 'Total', 'R$&nbsp;472,50'], escape: false)
        ->assertSee(__('bookings.request.send'));

    expect(Booking::count())->toBe(0);
});

it('sends the request with the values copied from the listing (RF-14, RN-24)', function () {
    $listing = ersListing();

    $response = $this->actingAs($this->owner)
        ->post(route('bookings.request.store', $listing), requestPayload($this->medium, $this->small));

    $booking = Booking::sole();
    $response->assertSessionHasNoErrors()->assertRedirect(route('bookings.show', $booking));

    expect($booking->status)->toBe(BookingStatus::Requested)
        ->and($booking->pet_owner_id)->toBe($this->owner->id)
        ->and($booking->host_id)->toBe($listing->user_id)
        ->and($booking->starts_at->format('Y-m-d H:i'))->toBe('2026-12-10 10:00')
        ->and($booking->nights)->toBe(3)
        ->and($booking->base_amount_cents)->toBe(45000)
        ->and($booking->price_cents)->toBe(47250)
        ->and($booking->service_fee_percent)->toBe(5)
        ->and($booking->response_due_at->format('Y-m-d H:i'))->toBe('2026-12-03 09:00');

    $thor = $booking->pets->firstWhere('id', $this->medium->id)->pivot;
    $mel = $booking->pets->firstWhere('id', $this->small->id)->pivot;
    expect([$thor->species, $thor->size, $thor->daily_rate_cents, $thor->uses_host_food, $thor->food_description, $thor->food_daily_price_cents, $thor->medication_instructions])
        ->toBe([PetSpecies::Dog, PetSize::Medium, 8000, true, 'Golden', 1000, 'Vermífugo, 1 comprimido às 8h'])
        ->and([$mel->daily_rate_cents, $mel->uses_host_food, $mel->food_description, $mel->food_daily_price_cents, $mel->medication_instructions])
        ->toBe([6000, false, null, null, null]);

    // RF-22: the request opens the history.
    $event = $booking->events()->sole();
    expect($event->from_status)->toBeNull()
        ->and($event->to_status)->toBe(BookingStatus::Requested)
        ->and($event->actor_id)->toBe($this->owner->id);

    // RN-24: a later change in the listing does not affect the booking.
    $listing->rates()->update(['daily_rate_cents' => 99900]);
    expect($booking->refresh()->price_cents)->toBe(47250);
});

it('gives the host until the check in when it comes before 48 hours (RN-11)', function () {
    $listing = ersListing();

    $this->actingAs($this->owner)->post(route('bookings.request.store', $listing), requestPayload($this->medium, $this->small, [
        'starts_at' => '02/12/2026 08:00',
        'ends_at' => '03/12/2026 08:00',
    ]))->assertSessionHasNoErrors();

    expect(Booking::sole()->response_due_at->format('Y-m-d H:i'))->toBe('2026-12-02 08:00');
});

it('records the pet shop wished by the pet owner (RN-10)', function () {
    $listing = ersListing();

    $this->actingAs($this->owner)->post(route('bookings.request.store', $listing), requestPayload($this->medium, $this->small, [
        'has_pet_shop' => '1',
        'pet_shop' => [
            'name' => 'Pet Feliz',
            'address' => 'Av. Deputado Esteves Rodrigues, 100',
            'scheduled_at' => '11/12/2026 14:00',
            'service' => 'Banho e tosa',
            'payment_method' => 'in_hand',
        ],
    ]))->assertSessionHasNoErrors();

    $petShop = Booking::sole()->petShop;
    expect($petShop->name)->toBe('Pet Feliz')
        ->and($petShop->scheduled_at->format('Y-m-d H:i'))->toBe('2026-12-11 14:00')
        ->and($petShop->payment_method)->toBe(PetShopPaymentMethod::InHand);
});

it('refuses a pet shop outside the stay', function () {
    $this->actingAs($this->owner)->post(route('bookings.request.store', ersListing()), requestPayload($this->medium, $this->small, [
        'has_pet_shop' => '1',
        'pet_shop' => ['name' => 'Pet Feliz', 'address' => 'Av. Brasil, 1', 'scheduled_at' => '20/12/2026 14:00', 'service' => 'Banho', 'payment_method' => 'prepaid'],
    ]))->assertSessionHasErrors(['pet_shop.scheduled_at' => __('bookings.request.pet_shop_outside_stay')]);

    expect(Booking::count())->toBe(0);
});

it('refuses a request that breaks a booking rule', function (Closure $arrange, string $message) {
    $listing = ersListing();
    [$payload, $field] = $arrange->call($this, $listing);

    $this->actingAs($this->owner)
        ->post(route('bookings.request.store', $listing), $payload)
        ->assertSessionHasErrors([$field => $message]);

    expect(Booking::where('pet_owner_id', $this->owner->id)->count())->toBe(0);
})->with([
    'pet of a species without rate (RN-04)' => [function () {
        $cat = Pet::factory()->create(['user_id' => $this->owner->id, 'name' => 'Mia', 'species' => PetSpecies::Cat]);

        return [requestPayload($this->medium, $cat), "pets.{$cat->id}"];
    }, 'Este anúncio não aceita a espécie e o porte de Mia.'],
    'compatible pet without a food choice (RN-08)' => [
        fn () => [requestPayload($this->medium, $this->small, ['food' => []]), "food.{$this->medium->id}"],
        'Escolha a ração de Thor: a do anfitrião ou a própria.',
    ],
    'host food for an incompatible pet (RN-08)' => [
        fn () => [requestPayload($this->medium, $this->small, ['food' => [$this->medium->id => 'own', $this->small->id => 'host']]), "pets.{$this->small->id}"],
        'O anfitrião não oferece ração para Mel: ele precisa levar a própria ração.',
    ],
    'more pets than slots (RN-03)' => [function (Listing $listing) {
        $listing->update(['capacity' => 1]);

        return [requestPayload($this->medium, $this->small), 'pets'];
    }, 'Este anúncio hospeda no máximo 1 pet.'],
    'blocked period (RF-10)' => [function (Listing $listing) {
        $listing->unavailablePeriods()->create(['starts_at' => '2026-12-12 00:00', 'ends_at' => '2026-12-20 00:00']);

        return [requestPayload($this->medium, $this->small), 'starts_at'];
    }, 'O anfitrião marcou parte desse período como indisponível.'],
    'no room for the period (RN-03)' => [function (Listing $listing) {
        Booking::factory()->for($listing)->status(BookingStatus::Confirmed)->withPets()->create([
            'starts_at' => '2026-12-11 10:00', 'ends_at' => '2026-12-12 10:00',
        ]);

        return [requestPayload($this->medium, $this->small), 'starts_at'];
    }, 'Não há vagas para esses pets em todo o período. Escolha outras datas.'],
    'longer than 30 nights (RN-05)' => [
        fn () => [requestPayload($this->medium, $this->small, ['ends_at' => '10/01/2027 10:01']), 'ends_at'],
        'A reserva pode ter no máximo 30 diárias.',
    ],
    'check in in the past (RN-05)' => [
        fn () => [requestPayload($this->medium, $this->small, ['starts_at' => '30/11/2026 10:00']), 'starts_at'],
        'A entrada deve ser futura.',
    ],
]);

it('refuses pets of another user or archived', function (Closure $makePet) {
    $listing = ersListing();
    $pet = $makePet->call($this);

    $this->actingAs($this->owner)
        ->post(route('bookings.request.store', $listing), requestPayload($this->medium, $pet, ['food' => [$this->medium->id => 'own']]))
        ->assertSessionHasErrors('pets.1');

    expect(Booking::count())->toBe(0);
})->with([
    'of another user' => [fn () => Pet::factory()->create()],
    'archived' => [fn () => Pet::factory()->create(['user_id' => $this->owner->id, 'archived_at' => now()])],
]);

it('does not let the host book the own listing (RN-01)', function () {
    $listing = ersListing(['user_id' => $this->owner->id]);

    $this->actingAs($this->owner)->get(route('bookings.request.create', $listing))->assertForbidden();
    $this->post(route('bookings.request.store', $listing), requestPayload($this->medium, $this->small))
        ->assertSessionHasErrors(['listing' => __('bookings.request.own_listing')]);
    $this->get(route('listings.show', $listing))
        ->assertSee(__('listings.own_listing'))
        ->assertDontSee(route('bookings.request.create', $listing));

    expect(Booking::count())->toBe(0);
});

it('does not take requests for a listing that is not published', function () {
    $listing = ersListing(['status' => 'paused']);

    $this->actingAs($this->owner)->get(route('bookings.request.create', $listing))->assertNotFound();
    $this->post(route('bookings.request.store', $listing), requestPayload($this->medium, $this->small))->assertNotFound();
});

it('opens the listing calendar on the period of the search and sends it to the request', function () {
    $listing = ersListing();

    // The search sends moments; the calendar marks their days and adds them to the book link.
    $this->actingAs($this->owner)
        ->get(route('listings.show', ['listing' => $listing, 'starts_at' => '2026-12-10T12:00', 'ends_at' => '2026-12-13T12:00']))
        ->assertOk()
        ->assertSee('2026-12-10', escape: false)
        ->assertSee('2026-12-13', escape: false)
        ->assertSee('href="'.route('bookings.request.create', $listing).'"', escape: false)
        ->assertSee('new URLSearchParams({ starts_at: moment(checkIn), ends_at: moment(checkOut) })', escape: false);
});

it('fills the period of the request with the days chosen on the listing', function () {
    $listing = ersListing();

    $this->actingAs($this->owner)
        ->get(route('bookings.request.create', ['listing' => $listing, 'starts_at' => '2026-12-10T12:00', 'ends_at' => '2026-12-13T12:00']))
        ->assertOk()
        ->assertSee('<input type="hidden" name="starts_at" value="2026-12-10T12:00"', escape: false)
        ->assertSee('<input type="hidden" name="ends_at" value="2026-12-13T12:00"', escape: false)
        ->assertSee('10/12/2026 → 13/12/2026')
        // The pet shop day and payment use the calendar and dropdown fields, which send these inputs.
        ->assertSee('<input type="hidden" name="pet_shop[scheduled_at]"', escape: false)
        ->assertSee('<input type="hidden" name="pet_shop[payment_method]"', escape: false)
        ->assertSee('Thor')
        ->assertSee('Mel');
});

it('accepts the period sent by the calendar fields', function () {
    $listing = ersListing();

    $this->actingAs($this->owner)
        ->post(route('bookings.request.store', $listing), requestPayload($this->medium, $this->small, [
            'starts_at' => '2026-12-10T14:00',
            'ends_at' => '2026-12-13T11:00',
        ]))
        ->assertSessionHasNoErrors();

    expect(Booking::sole()->starts_at->format('Y-m-d H:i'))->toBe('2026-12-10 14:00')
        ->and(Booking::sole()->nights)->toBe(3);
});

it('shows the price of a night, which the calendar turns into the total of the chosen nights', function () {
    $listing = ersListing();

    // Cheapest rate: small dog at R$ 60,00, R$ 63,00 with the fee.
    $this->get(route('listings.show', $listing))
        ->assertSeeInOrder([__('listings.from_price'), 'R$&nbsp;63,00', __('listings.per_night')], escape: false)
        ->assertSee('nightly: 6300', escape: false)
        ->assertSee('money(nightly * nights)', escape: false);
});

it('shows both parties what was requested', function () {
    $listing = ersListing(['street' => 'Rua das Acácias', 'street_number' => '448']);
    $this->actingAs($this->owner)->post(route('bookings.request.store', $listing), requestPayload($this->medium, $this->small, [
        'has_pet_shop' => '1',
        'pet_shop' => ['name' => 'Pet Feliz', 'address' => 'Av. Brasil, 1', 'scheduled_at' => '11/12/2026 14:00', 'service' => 'Banho', 'payment_method' => 'prepaid'],
    ]));
    $booking = Booking::sole();

    foreach ([$this->owner, $listing->host] as $party) {
        $this->actingAs($party)->get(route('bookings.show', $booking))
            ->assertOk()
            ->assertSee('O anfitrião responde até 03/12/2026 09:00.')
            ->assertSeeInOrder(['Thor', 'Ração do anfitrião: Golden', 'Vermífugo, 1 comprimido às 8h', 'Mel', 'Leva a própria ração'])
            ->assertSeeInOrder(['Pet Feliz', 'Banho', '11/12/2026 14:00', 'Já pago ao petshop'])
            ->assertSeeInOrder(['Diárias e ração', 'R$&nbsp;450,00', 'Taxa de serviço (5%)', 'R$&nbsp;22,50'], escape: false);
    }
});

it('shows the full address to the pet owner only after the payment (RN-22)', function (BookingStatus $status, bool $revealed) {
    $listing = ersListing(['street' => 'Rua das Acácias', 'street_number' => '448']);
    $booking = Booking::factory()->for($listing)->status($status)->withPets()->create(['pet_owner_id' => $this->owner->id]);

    $response = $this->actingAs($this->owner)->get(route('bookings.show', $booking))->assertOk();

    $revealed ? $response->assertSee('Rua das Acácias, 448') : $response->assertDontSee('Rua das Acácias');
})->with([
    'requested' => [BookingStatus::Requested, false],
    'accepted' => [BookingStatus::Accepted, false],
    'confirmed' => [BookingStatus::Confirmed, true],
    'in progress' => [BookingStatus::InProgress, true],
    'completed' => [BookingStatus::Completed, false],
]);

it('shows the phone and the e-mail only between the parties, once the stay is paid (RNF-03)', function (BookingStatus $status, bool $revealed) {
    $listing = ersListing();
    $listing->host->update(['phone' => '38999991234', 'email' => 'carol@example.com']);
    $this->owner->update(['phone' => '3832210000', 'email' => 'lucia@example.com']);
    $booking = Booking::factory()->for($listing)->status($status)->withPets()->create(['pet_owner_id' => $this->owner->id]);

    $ownerView = $this->actingAs($this->owner)->get(route('bookings.show', $booking))->assertOk();
    $hostView = $this->actingAs($listing->host)->get(route('bookings.show', $booking))->assertOk();

    if ($revealed) {
        $ownerView->assertSee('(38) 99999-1234')->assertSee('carol@example.com');
        $hostView->assertSee('(38) 3221-0000')->assertSee('lucia@example.com');
    } else {
        $ownerView->assertDontSee('(38) 99999-1234')->assertSee(__('bookings.contact.after_payment'));
        $hostView->assertDontSee('(38) 3221-0000')->assertDontSee('lucia@example.com');
    }
})->with([
    'requested' => [BookingStatus::Requested, false],
    'accepted' => [BookingStatus::Accepted, false],
    'confirmed' => [BookingStatus::Confirmed, true],
    'in progress' => [BookingStatus::InProgress, true],
    'completed' => [BookingStatus::Completed, false],
]);

it('sends the summary to the page in the background as the form changes (RF-14)', function () {
    $listing = ersListing();

    $html = $this->actingAs($this->owner)
        ->postJson(route('bookings.request.review', $listing), requestPayload($this->medium, $this->small))
        ->assertOk()
        ->json('html');

    expect($html)->toContain('R$&nbsp;450,00', 'R$&nbsp;22,50', 'R$&nbsp;472,50')
        ->and(Booking::count())->toBe(0);
});

it('explains in the background why the period cannot be booked', function () {
    $listing = ersListing();
    $listing->unavailablePeriods()->create(['starts_at' => '2026-12-12 00:00', 'ends_at' => '2026-12-20 00:00']);

    $this->actingAs($this->owner)
        ->postJson(route('bookings.request.review', $listing), requestPayload($this->medium, $this->small))
        ->assertJsonValidationErrors(['starts_at' => 'O anfitrião marcou parte desse período como indisponível.']);
});

it('disables in the calendar the nights the listing cannot take (RF-10)', function () {
    // The calendars get the nights as JSON inside the Alpine data.
    $listing = ersListing();
    $listing->unavailablePeriods()->create(['starts_at' => '2026-12-12 14:00', 'ends_at' => '2026-12-13 10:00']);

    $this->actingAs($this->owner)->get(route('bookings.request.create', $listing))
        ->assertOk()
        ->assertSee('\u0022blocked\u0022:[\u00222026-12-12\u0022]', escape: false);

    $this->get(route('listings.show', $listing))->assertOk()->assertSee('\u0022blocked\u0022:[\u00222026-12-12\u0022]', escape: false);
});
