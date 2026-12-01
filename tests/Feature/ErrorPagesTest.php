<?php

use App\Models\Listing;

it('tells in portuguese that a page does not exist (RNF-13)', function () {
    $this->get('/pagina-que-nao-existe')
        ->assertNotFound()
        ->assertSee('Página não encontrada')
        ->assertSee(__('errors.back_home'))
        ->assertDontSee('Not Found');
});

it('shows the reason given when an action is refused', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($listing->host)
        ->get(route('bookings.request.create', $listing))
        ->assertForbidden()
        ->assertSee(__('errors.403.title'))
        ->assertSee(__('bookings.request.own_listing'));
});

it('explains a refusal without a reason in portuguese', function () {
    $listing = Listing::factory()->create();

    $this->actingAs(Listing::factory()->create()->host)
        ->get(route('listings.edit', $listing))
        ->assertForbidden()
        ->assertSee(__('errors.403.message'))
        ->assertDontSee('This action is unauthorized.');
});
