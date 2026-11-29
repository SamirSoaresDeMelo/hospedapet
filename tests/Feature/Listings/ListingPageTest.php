<?php

use App\Enums\PetSize;
use App\Enums\PetSpecies;
use App\Models\Listing;
use App\Models\User;

it('shows the public data of a published listing to visitors (RF-13)', function () {
    $host = User::factory()->create(['name' => 'Carol']);
    $listing = Listing::factory()->for($host, 'host')->create([
        'title' => 'Casa com quintal',
        'description' => 'Quintal gramado e passeios diários.',
        'neighborhood' => 'Jardim São Luiz',
        'city' => 'Montes Claros',
    ]);
    $listing->rates()->create(['species' => PetSpecies::Cat, 'size' => PetSize::Small, 'daily_rate_cents' => 5000]);
    $food = $listing->food()->create(['description' => 'Golden Fórmula Adultos', 'daily_price_cents' => 800]);
    $food->compatibilities()->create(['species' => PetSpecies::Dog, 'size' => PetSize::Small]);

    $this->get(route('listings.show', $listing))
        ->assertOk()
        ->assertSee('Casa com quintal')
        ->assertSee('Quintal gramado e passeios diários.')
        ->assertSee('Jardim São Luiz, Montes Claros, MG')
        ->assertSee('Espaço hospedado por Carol')
        // Prices with the 5% fee: R$ 60,00 → 63,00, R$ 50,00 → 52,50 and food R$ 8,00 → 8,40.
        ->assertSeeInOrder(['Preços por diária', 'Cão', 'Pequeno', 'R$&nbsp;63,00', 'Gato', 'Pequeno', 'R$&nbsp;52,50'], escape: false)
        ->assertSeeInOrder(['Ração oferecida', 'Golden Fórmula Adultos', 'R$&nbsp;8,40', 'Cão pequeno'], escape: false)
        ->assertSee(__('listings.new'));
});

it('hides the street and number of the address (RN-22)', function () {
    $listing = Listing::factory()->create(['street' => 'Rua das Acácias', 'street_number' => '448', 'zip_code' => '39401001']);

    $this->get(route('listings.show', $listing))
        ->assertOk()
        ->assertDontSee('Rua das Acácias')
        ->assertDontSee('39401')
        ->assertDontSee('448');
});

it('hides a listing that is not published from everyone but its host', function (string $state) {
    $listing = Listing::factory()->{$state}()->create();

    $this->get(route('listings.show', $listing))->assertNotFound();
    $this->actingAs(User::factory()->create())->get(route('listings.show', $listing))->assertNotFound();
    $this->actingAs($listing->host)->get(route('listings.show', $listing))->assertOk();
})->with(['draft', 'paused']);

it('links the search results to the listing page', function () {
    $listing = Listing::factory()->create();

    $this->get(route('listings.search'))->assertSee(route('listings.show', $listing));
});
