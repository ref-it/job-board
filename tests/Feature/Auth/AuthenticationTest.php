<?php

use App\Http\Requests\Auth\LoginRequest;
use App\Models\Organization;

test('login screen can be rendered', function (): void {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using the login screen', function (): void {
    $user = Organization::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can not authenticate with invalid password', function (): void {
    $user = Organization::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function (): void {
    $user = Organization::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/');
});

test('failed logins are limited per IP address, whatever the account', function (): void {
    foreach (range(1, LoginRequest::MAX_PER_IP) as $i) {
        $this->post('/login', ['email' => "user{$i}@example.org", 'password' => 'wrong']);
    }
    $user = Organization::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors(['email']);
    $this->assertGuest();

    $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1'])->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->assertAuthenticated();
});
