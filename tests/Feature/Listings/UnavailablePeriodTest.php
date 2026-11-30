<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\User;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 1)->setTime(9, 0));
});

it('marks a period as unavailable, typed as dd/mm/aaaa hh:mm (RF-10)', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($listing->host)
        ->post(route('listings.unavailable-periods.store', $listing), ['starts_at' => '20/12/2026 10:00', 'ends_at' => '27/12/2026 18:00'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('listings.edit', $listing));

    $period = $listing->unavailablePeriods()->sole();
    expect($period->starts_at->format('Y-m-d H:i'))->toBe('2026-12-20 10:00')
        ->and($period->ends_at->format('Y-m-d H:i'))->toBe('2026-12-27 18:00');

    $this->get(route('listings.section', [$listing, 'availability']))->assertSee('De 20/12/2026 10:00 até 27/12/2026 18:00');
});

it('refuses a period that overlaps a confirmed stay (RN-23)', function (BookingStatus $status) {
    $listing = Listing::factory()->create();
    Booking::factory()->for($listing)->status($status)->create([
        'starts_at' => now()->setDate(2026, 12, 22)->setTime(10, 0),
        'ends_at' => now()->setDate(2026, 12, 24)->setTime(10, 0),
    ]);

    $this->actingAs($listing->host)
        ->post(route('listings.unavailable-periods.store', $listing), ['starts_at' => '20/12/2026 10:00', 'ends_at' => '23/12/2026 10:00'])
        ->assertSessionHasErrors(['starts_at' => __('listings.unavailability.overlaps_stays')]);

    expect($listing->unavailablePeriods()->count())->toBe(0);
})->with([BookingStatus::Confirmed, BookingStatus::InProgress]);

it('accepts a period next to a stay or over a request not yet paid', function (BookingStatus $status, string $endsAt) {
    $listing = Listing::factory()->create();
    Booking::factory()->for($listing)->status($status)->create([
        'starts_at' => now()->setDate(2026, 12, 22)->setTime(10, 0),
        'ends_at' => now()->setDate(2026, 12, 24)->setTime(10, 0),
    ]);

    $this->actingAs($listing->host)
        ->post(route('listings.unavailable-periods.store', $listing), ['starts_at' => '20/12/2026 10:00', 'ends_at' => $endsAt])
        ->assertSessionHasNoErrors();

    expect($listing->unavailablePeriods()->count())->toBe(1);
})->with([
    'confirmed stay starting when the block ends' => [BookingStatus::Confirmed, '22/12/2026 10:00'],
    'overlapping request' => [BookingStatus::Requested, '23/12/2026 10:00'],
]);

it('refuses a period that overlaps another block', function () {
    $listing = Listing::factory()->create();
    $listing->unavailablePeriods()->create(['starts_at' => '2026-12-21 00:00', 'ends_at' => '2026-12-22 00:00']);

    $this->actingAs($listing->host)
        ->post(route('listings.unavailable-periods.store', $listing), ['starts_at' => '20/12/2026 10:00', 'ends_at' => '21/12/2026 10:00'])
        ->assertSessionHasErrors(['starts_at' => __('listings.unavailability.overlaps_block')]);
});

it('refuses an invalid period next to the field', function (array $payload, string $field, string $message) {
    $listing = Listing::factory()->create();

    $this->actingAs($listing->host)
        ->post(route('listings.unavailable-periods.store', $listing), $payload)
        ->assertSessionHasErrors([$field => $message]);
})->with([
    'in the past' => [['starts_at' => '30/11/2026 10:00', 'ends_at' => '02/12/2026 10:00'], 'starts_at', 'A entrada deve ser futura.'],
    'ends before it starts' => [['starts_at' => '20/12/2026 10:00', 'ends_at' => '19/12/2026 10:00'], 'ends_at', 'A saída deve ser posterior à entrada.'],
    'date that does not exist' => [['starts_at' => '31/02/2027 10:00', 'ends_at' => '05/03/2027 10:00'], 'starts_at', 'Informe a entrada como dd/mm/aaaa hh:mm.'],
]);

it('frees a period', function () {
    $listing = Listing::factory()->create();
    $period = $listing->unavailablePeriods()->create(['starts_at' => '2026-12-21 00:00', 'ends_at' => '2026-12-22 00:00']);

    $this->actingAs($listing->host)
        ->delete(route('listings.unavailable-periods.destroy', [$listing, $period]))
        ->assertRedirect(route('listings.edit', $listing));

    expect($listing->unavailablePeriods()->count())->toBe(0);
});

it('lets only the host change the calendar', function () {
    $listing = Listing::factory()->create();
    $period = $listing->unavailablePeriods()->create(['starts_at' => '2026-12-21 00:00', 'ends_at' => '2026-12-22 00:00']);
    $this->actingAs(User::factory()->create());

    $this->post(route('listings.unavailable-periods.store', $listing), ['starts_at' => '20/12/2026 10:00', 'ends_at' => '21/12/2026 10:00'])
        ->assertForbidden();
    $this->delete(route('listings.unavailable-periods.destroy', [$listing, $period]))->assertForbidden();

    expect($listing->unavailablePeriods()->count())->toBe(1);
});

it('does not free a period through another listing', function () {
    $listing = Listing::factory()->create();
    $other = Listing::factory()->create(['user_id' => $listing->user_id]);
    $period = $other->unavailablePeriods()->create(['starts_at' => '2026-12-21 00:00', 'ends_at' => '2026-12-22 00:00']);

    $this->actingAs($listing->host)
        ->delete(route('listings.unavailable-periods.destroy', [$listing, $period]))
        ->assertNotFound();

    expect($other->unavailablePeriods()->count())->toBe(1);
});
