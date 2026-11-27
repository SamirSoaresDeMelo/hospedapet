<?php

test('the sign in pages show the hospedapet brand', function (string $page) {
    $this->get($page)
        ->assertOk()
        ->assertSee(asset('images/brand/logo.png'))
        ->assertSee(__('layout.brand_first_line'));
})->with(['/login', '/register', '/forgot-password']);
