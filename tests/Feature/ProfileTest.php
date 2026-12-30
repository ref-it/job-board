<?php

use App\Livewire\Profile\Company;
use App\Models\Organization;
use Livewire\Livewire;

test('profile page is displayed', function (): void {
    $user = Organization::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get('/profile');

    $response->assertOk();
});

test('profile information can be updated', function (): void {
    $user = Organization::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'email_password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $user->refresh();

    $this->assertSame('Test User', $user->name);
    $this->assertSame('test@example.com', $user->email);
    $this->assertNull($user->email_verified_at);
});

test('email verification status is unchanged when the email address is unchanged', function (): void {
    $user = Organization::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch('/profile', [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/profile');

    $this->assertNotNull($user->refresh()->email_verified_at);
});

test('user can delete their account', function (): void {
    $user = Organization::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete('/profile', [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
    $this->assertNull($user->fresh());
});

test('correct password must be provided to delete account', function (): void {
    $user = Organization::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from('/profile')
        ->delete('/profile', [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    $this->assertNotNull($user->fresh());
});

test('organisations edit their company data in the profile', function (): void {
    $organization = Organization::factory()->create(['name' => 'ACME GmbH']);
    $this->actingAs($organization);

    Livewire::test(Company::class)
        ->assertSet('company.description', $organization->description)
        ->set('company.description', longText('Neue Beschreibung'))
        ->set('company.linkedin', 'acme')
        ->call('save')
        ->assertHasNoErrors();

    expect($organization->refresh()->description)->toContain('Neue Beschreibung')
        ->and($organization->linkedin)->toBe('acme')
        ->and($organization->name)->toBe('ACME GmbH');
});

test('the email address is only changed with the current password', function (?string $password): void {
    $user = Organization::factory()->create();

    $this->actingAs($user)
        ->patch('/profile', ['name' => 'Test User', 'email' => 'test@example.com', 'email_password' => $password])
        ->assertSessionHasErrors(['email_password']);

    expect($user->fresh()?->email)->toBe($user->email);
})->with([null, 'wrong-password']);
