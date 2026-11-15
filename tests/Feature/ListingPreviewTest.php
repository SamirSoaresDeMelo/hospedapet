<?php

use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->app->setLocale('pt_BR');
});

function previewListing(array $overrides = []): array
{
    return array_replace(Route::getRoutes()->getByName('listings.preview')->defaults['data']['listing'], $overrides);
}

it('renders the listing preview page with translated interface text', function () {
    $this->get(route('listings.preview'))
        ->assertOk()
        ->assertSee('Apto São Luiz')
        ->assertSee('Espaço hospedado por Carol')
        ->assertSee('Mostrar todas as 22 avaliações')
        ->assertSee(route('login'));
});

it('shows the public listing data required by RF-13', function () {
    $this->get(route('listings.preview'))
        ->assertOk()
        ->assertSee('Jardim São Luiz, Montes Claros, MG')
        ->assertSeeInOrder(['Preços por diária', 'Cão', 'Pequeno', 'R$&nbsp;199,50', 'Gato', 'Pequeno', 'R$&nbsp;157,50'], escape: false)
        ->assertSeeInOrder(['Ração oferecida', 'Golden Fórmula Adultos', 'R$&nbsp;8,40', 'Cão pequeno, Cão médio, Gato pequeno'], escape: false)
        ->assertSeeInOrder(['a partir de', 'R$&nbsp;157,50'], escape: false)
        ->assertSee('4,9')
        ->assertDontSee('4.91')
        ->assertSeeInOrder(['28/10/2026', '14/09/2026', '02/07/2026', '19/05/2026'])
        ->assertDontSee('Enviar mensagem ao anfitrião');
});

it('shows "Novo" instead of a rating when the listing has no reviews', function () {
    $this->view('listings.show', ['listing' => previewListing(['reviews_count' => 0, 'reviews' => []])])
        ->assertSee('Novo')
        ->assertSee('Este anúncio ainda não tem avaliações.')
        ->assertDontSee('0 reviews')
        ->assertDontSee('Mostrar todas as 0 avaliações');
});

it('says when the host does not offer food', function () {
    $this->view('listings.show', ['listing' => previewListing(['food' => null])])
        ->assertSee('Este anfitrião não oferece ração.')
        ->assertDontSee('Golden Fórmula Adultos');
});
