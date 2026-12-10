<?php

test('guest diarahkan ke katalog publik', function () {
    $response = $this->get(route('home'));

    $response->assertRedirect(route('catalog'));
});

test('katalog dapat diakses tanpa login', function () {
    $response = $this->get(route('catalog'));

    $response->assertOk();
});
