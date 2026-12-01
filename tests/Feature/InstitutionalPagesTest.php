<?php

use App\Models\User;
use Illuminate\Support\Facades\Log;

it('opens the pages of the footer to everyone', function (string $route, string $text) {
    $this->get(route($route))->assertOk()->assertSee($text);
})->with([
    'help center' => ['pages.help', 'Como funciona a reserva?'],
    'cancellation' => ['pages.cancellation', 'Opções de cancelamento'],
    'host resources' => ['pages.host-resources', 'Recursos para anfitriões'],
    'founders' => ['pages.founders', 'Pedro Lucas Barbosa Fernandes'],
    'company' => ['pages.company', 'Informações da empresa'],
    'report' => ['pages.report', 'Reporte um problema'],
]);

it('tells the rules with the values the system applies (RN-13)', function () {
    config(['hospedapet.full_refund_hours' => 6, 'hospedapet.late_refund_percent' => 40]);

    $this->get(route('pages.cancellation'))
        ->assertOk()
        ->assertSee('Com 6 horas ou mais de antecedência')
        ->assertSee('O tutor recebe 40% do valor pago')
        ->assertDontSee(':full_refund_hours');
});

it('links every item of the footer and the social profiles', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee(route('pages.help'))
        ->assertSee(route('pages.cancellation'))
        ->assertSee(route('pages.report'))
        ->assertSee(route('pages.host-resources'))
        ->assertSee(route('pages.founders'))
        ->assertSee(route('pages.company'))
        ->assertSee('https://www.instagram.com/hospedapet')
        ->assertDontSee('href="#"', escape: false)
        ->assertDontSee('Português (BR)');
});

it('logs a reported problem with what was informed', function () {
    $user = User::factory()->create(['email' => 'carol@example.com']);
    Log::spy();

    $this->actingAs($user)
        ->post(route('pages.report.store'), [
            'category' => 'booking',
            'page' => 'http://localhost/bookings',
            'feedback' => 'O valor da reserva não apareceu no resumo.',
            'email' => 'carol@example.com',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('pages.report'))
        ->assertSessionHas('success', __('pages.report.sent'));

    Log::shouldHaveReceived('info')->once()->withArgs(fn (string $message, array $context): bool => $message === 'Error reported: O valor da reserva não apareceu no resumo.'
        && $context['category'] === 'booking'
        && $context['page'] === 'http://localhost/bookings'
        && $context['email'] === 'carol@example.com'
        && $context['user_id'] === $user->id);
});

it('refuses an incomplete report next to the field', function (array $payload, string $field) {
    Log::spy();

    $this->post(route('pages.report.store'), [...['category' => 'site', 'feedback' => 'O site não carregou a busca.'], ...$payload])
        ->assertSessionHasErrors($field);

    Log::shouldNotHaveReceived('info');
})->with([
    'no category' => [['category' => ''], 'category'],
    'unknown category' => [['category' => 'spam'], 'category'],
    'no feedback' => [['feedback' => ''], 'feedback'],
    'feedback too short' => [['feedback' => 'Erro'], 'feedback'],
    'invalid e-mail' => [['email' => 'carol'], 'email'],
]);
