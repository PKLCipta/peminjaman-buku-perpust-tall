<?php

use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'username' => 'testuser',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();

    test('registration rejects duplicate email', function () {
        $existingUser = User::factory()->create([
            'email' => 'duplicate@example.com',
        ]);

        $response = $this->post(route('register.store'), [
            'name' => 'User Baru',
            'email' => $existingUser->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
    });

    test('registration rejects mismatched passwords', function () {
        $response = $this->post(route('register.store'), [
            'name' => 'User Baru',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password456',
        ]);

        $response->assertSessionHasErrors('password');
    });
    test('username must be unique', function () {
        User::factory()->create([
            'username' => 'testuser',
        ]);

        $response = $this->post(route('register.store'), [
            'name' => 'Another User',
            'username' => 'testuser',
            'email' => 'another@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('username');

        $this->assertGuest();
    });
});
