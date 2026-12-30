<?php

use App\Models\Admin;
use App\Models\OidcSession;
use App\Models\Organization;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    // Sessions the back-channel logout has to end, kept where production keeps them
    config(['session.driver' => 'database']);

    $this->admin = Admin::factory()->create(['sub' => 'sub-123']);
    $this->otherAdmin = Admin::factory()->create(['sub' => 'sub-456']);

    foreach (['laravel-a', 'laravel-b', 'laravel-c'] as $id) {
        DB::table('sessions')->insert(['id' => $id, 'payload' => '', 'last_activity' => time()]);
    }

    OidcSession::create(['sid' => 'sid-a', 'session_id' => 'laravel-a', 'admin_id' => $this->admin->id]);
    OidcSession::create(['sid' => 'sid-b', 'session_id' => 'laravel-b', 'admin_id' => $this->admin->id]);
    OidcSession::create(['sid' => 'sid-c', 'session_id' => 'laravel-c', 'admin_id' => $this->otherAdmin->id]);
});

/**
 * @return list<string>
 */
function remainingSessions(): array
{
    return array_values(DB::table('sessions')->orderBy('id')->pluck('id')->map(strval(...))->all());
}

test('a logout with sid ends only that session', function (): void {
    fakeOidcProvider()->shouldReceive('verifyLogoutToken')->with('logout-token')->andReturn(['sub' => 'sub-123', 'sid' => 'sid-a']);

    $this->post('/auth/backchannel-logout', ['logout_token' => 'logout-token'])
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private');

    expect(remainingSessions())->toBe(['laravel-b', 'laravel-c']);
});

test('a logout with only sub ends all sessions of that administrator', function (): void {
    fakeOidcProvider()->shouldReceive('verifyLogoutToken')->with('logout-token')->andReturn(['sub' => 'sub-123']);

    $this->post('/auth/backchannel-logout', ['logout_token' => 'logout-token'])->assertOk();

    expect(remainingSessions())->toBe(['laravel-c']);
});

test('an invalid logout token is rejected', function (): void {
    fakeOidcProvider()->shouldReceive('verifyLogoutToken')->andThrow(new UnexpectedValueException('Signature verification failed'));

    $this->post('/auth/backchannel-logout', ['logout_token' => 'forged'])->assertStatus(400);

    expect(remainingSessions())->toBe(['laravel-a', 'laravel-b', 'laravel-c']);
});

test('a request without logout token is rejected', function (): void {
    $this->post('/auth/backchannel-logout')->assertStatus(400);
});

test('a logout ends the login even if the id of the session changed', function (): void {
    fakeOidcProvider()->shouldReceive('verifyLogoutToken')->andReturn(['sub' => 'sub-123', 'sid' => 'sid-a']);
    $this->withSession(['oidc_sid' => 'sid-a']);
    auth('admin')->login($this->admin);
    $organization = Organization::factory()->create();

    // an organisation logs in in the same browser
    $this->post('/login', ['email' => $organization->email, 'password' => 'password']);
    $this->assertAuthenticatedAs($organization, 'web');
    $this->get('/admin/jobs')->assertOk();

    $this->post('/auth/backchannel-logout', ['logout_token' => 'logout-token'])->assertOk();
    auth()->forgetGuards();
    auth()->shouldUse('web');

    $this->get('/admin/jobs')->assertRedirect(route('admin.login'));
    $this->assertGuest('admin');
    $this->assertAuthenticated('web');
});
