<?php

test('returns a redirect from the home page', function () {
    $response = $this->get(route('home'));

    $response->assertRedirect(route('dashboard'));
});

test('guests are redirected to the login page from the dashboard', function () {
    $response = $this->followingRedirects()->get(route('home'));

    $response->assertOk();
    $response->assertSee('Inicia sesión');
});
