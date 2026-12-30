<?php

use App\Http\Controllers\Auth\RegisteredUserController;
use App\Models\Organization;

test('registration screen can be rendered', function (): void {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function (): void {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('registering needs the captcha', function (): void {
    config(['captcha.disable' => false]);

    $this->get('/register')->assertOk()->assertSee('<altcha-widget', false);
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'captcha' => 'wrong',
    ])->assertSessionHasErrors(['captcha']);

    expect(Organization::count())->toBe(0);

    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'captcha' => solveCaptcha(),
    ])->assertSessionHasNoErrors();

    expect(Organization::count())->toBe(1);
});

test('registrations are limited per hour', function (): void {
    foreach (range(1, RegisteredUserController::MAX_PER_HOUR + 1) as $i) {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => "test{$i}@example.com",
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);
        auth('web')->logout();
    }

    $response->assertSessionHasErrors(['email']);
    expect(Organization::count())->toBe(RegisteredUserController::MAX_PER_HOUR);
});
