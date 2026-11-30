<?php

test('a visitor reads the terms of use with the version accepted at sign up', function () {
    config(['hospedapet.consent_versions.terms' => '1.0']);

    $this->get(route('legal.terms'))
        ->assertOk()
        ->assertSee('Versão 1.0')
        ->assertSee('Cancelamento e interrupção')
        ->assertSee('Interrupção pelo Anfitrião, aceita pelo Tutor')
        ->assertSee('“Vaga”', false);
});

test('a visitor reads the privacy policy with the version accepted at sign up', function () {
    config(['hospedapet.consent_versions.privacy' => '1.0']);

    $this->get(route('legal.privacy'))
        ->assertOk()
        ->assertSee('Versão 1.0')
        ->assertSee('Direitos do titular')
        ->assertSee('Registros de acesso');
});

test('bold markers become strong tags while the text stays escaped', function () {
    $this->get(route('legal.terms'))
        ->assertSee('<strong class="font-semibold text-ink-surface">não é parte da hospedagem</strong>', false)
        ->assertDontSee('**');
});
