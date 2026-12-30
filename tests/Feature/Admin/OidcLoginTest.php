<?php

use App\Models\Admin;
use App\Models\OidcSession;
use App\Models\Organization;

beforeEach(function (): void {
    config(['services.openidconnect.admin_groups' => ['jobs-admins']]);
});

test('the admin login redirects to the provider', function (): void {
    fakeOidcProvider()->shouldReceive('redirect')->andReturn(redirect('https://idp.example.org/auth'));

    $this->get(route('admin.login'))->assertRedirect('https://idp.example.org/auth');
});

test('a member of an admin group is logged in as administrator', function (): void {
    fakeOidcUser();

    $this->get('/auth/callback')->assertRedirect(route('admin'));

    $admin = Admin::sole();
    expect($admin->sub)->toBe('sub-123')
        ->and($admin->name)->toBe('Jane Doe')
        ->and($admin->email)->toBe('jane@example.org')
        ->and($admin->groups)->toBe(['jobs-admins'])
        ->and(session('oidc_id_token'))->toBe('id-token-value')
        ->and(OidcSession::sole()->admin_id)->toBe($admin->id);
    $this->assertAuthenticatedAs($admin, 'admin');
    $this->assertGuest('web');
});

test('an existing administrator is found by sub', function (): void {
    $admin = Admin::factory()->create(['sub' => 'sub-123', 'name' => 'Old Name']);

    fakeOidcUser();

    $this->get('/auth/callback');

    expect(Admin::count())->toBe(1)
        ->and($admin->refresh()->name)->toBe('Jane Doe');
    $this->assertAuthenticatedAs($admin, 'admin');
});

test('someone outside the admin groups is refused', function (): void {
    fakeOidcUser(['groups' => ['students']]);

    $this->get('/auth/callback')->assertForbidden();

    expect(Admin::count())->toBe(0);
    $this->assertGuest('admin');
});

test('nobody is an administrator while no admin group is configured', function (): void {
    config(['services.openidconnect.admin_groups' => []]);
    fakeOidcUser();

    $this->get('/auth/callback')->assertForbidden();

    $this->assertGuest('admin');
});

test('the wildcard admin group lets in everybody the provider authenticates', function (): void {
    config(['services.openidconnect.admin_groups' => ['*']]);
    fakeOidcUser(['groups' => []]);

    $this->get('/auth/callback')->assertRedirect(route('admin'));

    $this->assertAuthenticatedAs(Admin::sole(), 'admin');
});

test('administrators are not stored as organisations', function (): void {
    fakeOidcUser(['email' => 'shared@example.org']);
    Organization::factory()->create(['email' => 'shared@example.org']);

    $this->get('/auth/callback');

    expect(Admin::count())->toBe(1)
        ->and(Organization::count())->toBe(1);
});

test('the admin logout ends the session at the provider', function (): void {
    $admin = Admin::factory()->create();

    fakeOidcProvider()->shouldReceive('logout')
        ->once()
        ->with('stored-id-token', route('start'))
        ->andReturn(redirect('https://idp.example.org/logout'));

    $this->actingAs($admin, 'admin')
        ->withSession(['oidc_id_token' => 'stored-id-token'])
        ->post(route('admin.logout'))
        ->assertRedirect('https://idp.example.org/logout');

    $this->assertGuest('admin');
});
