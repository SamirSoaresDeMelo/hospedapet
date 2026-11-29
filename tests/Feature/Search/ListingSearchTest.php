<?php

use App\Models\Listing;
use App\Models\User;

function searchPeriod(int $fromDay = 10, int $toDay = 11): array
{
    return [
        'starts_at' => now()->addDays($fromDay)->startOfHour()->format('Y-m-d\TH:i'),
        'ends_at' => now()->addDays($toDay)->startOfHour()->format('Y-m-d\TH:i'),
    ];
}

beforeEach(function () {
    $this->freezeTime();
});

it('is open to visitors', function () {
    Listing::factory()->create(['title' => 'Casa Alvo']);

    $this->get(route('listings.search'))->assertOk()->assertSee('Casa Alvo');
});

it('shows only published listings of other users', function () {
    $viewer = User::factory()->create();
    Listing::factory()->create(['title' => 'Visível']);
    Listing::factory()->draft()->create(['title' => 'Rascunho']);
    Listing::factory()->create(['title' => 'Pausado', 'status' => 'paused']);
    Listing::factory()->create(['title' => 'Do próprio usuário', 'user_id' => $viewer->id]);

    $this->actingAs($viewer)->get(route('listings.search'))
        ->assertOk()
        ->assertSee('Visível')
        ->assertDontSee('Rascunho')
        ->assertDontSee('Pausado')
        ->assertDontSee('Do próprio usuário');
});

it('filters by location, pet, quantity and price', function (array $filters, bool $found) {
    // R$ 60,00 for a small dog, shown as R$ 63,00. Capacity 2.
    Listing::factory()->create(['title' => 'Casa Alvo']);

    $response = $this->get(route('listings.search', $filters))->assertOk();

    $found ? $response->assertSee('Casa Alvo') : $response->assertDontSee('Casa Alvo');
})->with([
    'part of the city' => [['city' => 'montes'], true],
    'other city' => [['city' => 'Pirapora'], false],
    'neighborhood' => [['neighborhood' => 'Centro'], true],
    'other neighborhood' => [['neighborhood' => 'Major Prates'], false],
    'accepted pet' => [['species' => 'dog', 'size' => 'small'], true],
    'species not accepted' => [['species' => 'cat'], false],
    'size not accepted' => [['size' => 'large'], false],
    'as many pets as slots' => [['pets' => 2], true],
    'more pets than slots' => [['pets' => 3], false],
    'price equal to the minimum' => [['min_price' => '63,00'], true],
    'price below the minimum' => [['min_price' => '63,01'], false],
    'price equal to the maximum' => [['max_price' => '63,00'], true],
    'price above the maximum' => [['max_price' => '62,99'], false],
    'host food not offered' => [['host_food' => '1'], false],
]);

it('shows the lowest price among the rates that match, with the fee (RN-07)', function () {
    $listing = Listing::factory()->create();
    $listing->rates()->create(['species' => 'cat', 'size' => 'small', 'daily_rate_cents' => 4000]);

    $this->get(route('listings.search'))->assertSee('R$&nbsp;42,00', escape: false);
    $this->get(route('listings.search', ['species' => 'dog']))->assertSee('R$&nbsp;63,00', escape: false);
});

it('requires the host food to fit the searched pet', function () {
    $listing = Listing::factory()->create(['title' => 'Com Ração']);
    $listing->rates()->create(['species' => 'cat', 'size' => 'small', 'daily_rate_cents' => 4000]);
    $listing->food()->create(['description' => 'Ração', 'daily_price_cents' => 1000])
        ->compatibilities()->create(['species' => 'dog', 'size' => 'small']);

    $this->get(route('listings.search', ['host_food' => 1, 'species' => 'dog']))->assertSee('Com Ração');
    $this->get(route('listings.search', ['host_food' => 1, 'species' => 'cat']))->assertDontSee('Com Ração');
});

it('hides listings blocked in any part of the period (RN-03)', function () {
    Listing::factory()->create(['title' => 'Bloqueada'])->unavailablePeriods()->create(searchPeriod(10, 12));

    $this->get(route('listings.search', searchPeriod(11, 13)))->assertDontSee('Bloqueada');
    $this->get(route('listings.search', searchPeriod(12, 13)))->assertSee('Bloqueada');
    $this->get(route('listings.search', searchPeriod(8, 10)))->assertSee('Bloqueada');
});

it('never shows the street address (RN-22)', function () {
    Listing::factory()->create(['street' => 'Rua Secreta']);

    $this->get(route('listings.search'))->assertDontSee('Rua Secreta');
});

it('paginates and keeps the filters', function () {
    Listing::factory()->count(13)->create();

    $this->get(route('listings.search', ['city' => 'Montes']))
        ->assertSee('13 anúncios encontrados.')
        ->assertSee('city=Montes&amp;page=2', escape: false);
});

it('refuses invalid filters with a message', function (array $filters, string $field) {
    $this->get(route('listings.search', $filters))
        ->assertRedirect(route('listings.search'))
        ->assertSessionHasErrors($field);
})->with([
    'only check in' => [['starts_at' => '2099-01-01T10:00'], 'ends_at'],
    'only check out' => [['ends_at' => '2099-01-01T10:00'], 'starts_at'],
    'inverted period' => [['starts_at' => '2099-01-02T10:00', 'ends_at' => '2099-01-01T10:00'], 'ends_at'],
    'check in in the past' => [['starts_at' => '2000-01-01T10:00', 'ends_at' => '2099-01-01T10:00'], 'starts_at'],
    'no pets' => [['pets' => 0], 'pets'],
    'unreadable price' => [['min_price' => 'abc'], 'min_price_cents'],
    'inverted price range' => [['min_price' => '90,00', 'max_price' => '10,00'], 'max_price_cents'],
]);

it('reads the period typed as dd/mm/aaaa and shows it the same way (RNF-13)', function () {
    $this->travelTo('2026-12-01 09:00:00');
    Listing::factory()->create(['title' => 'Bloqueada'])
        ->unavailablePeriods()->create(['starts_at' => '2026-12-05 00:00', 'ends_at' => '2026-12-06 00:00']);

    // 5 December, not 12 May.
    $this->get(route('listings.search', ['starts_at' => '05/12/2026 10:00', 'ends_at' => '05/12/2026 18:00']))
        ->assertOk()
        ->assertDontSee('Bloqueada')
        ->assertSee('value="05/12/2026 10:00"', escape: false)
        ->assertSee('placeholder="dd/mm/aaaa hh:mm"', escape: false);
});

it('refuses dates that are not dd/mm/aaaa hh:mm', function (string $typed) {
    $this->travelTo('2026-12-01 09:00:00');

    $this->get(route('listings.search', ['starts_at' => $typed, 'ends_at' => '30/12/2026 10:00']))
        ->assertSessionHasErrors('starts_at');
})->with([
    'day that does not exist' => ['31/02/2027 10:00'],
    'month first' => ['12/25/2026 10:00'],
    'without time' => ['05/12/2026'],
    'hour out of range' => ['05/12/2026 25:00'],
    'free text' => ['amanhã'],
]);
