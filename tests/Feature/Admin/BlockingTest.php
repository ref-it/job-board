<?php

use App\Livewire\Admin\Organizations;
use App\Models\Admin;
use App\Models\JobOffer;
use App\Models\Organization;
use Livewire\Livewire;

beforeEach(function (): void {
    app()->setLocale('de');
    $this->admin = Admin::factory()->create(['name' => 'Ada Admin']);
});

test('administrators see the organisations and can block and unblock them', function (): void {
    $organization = Organization::factory()->create(['name' => 'ACME']);
    Organization::factory()->create(['name' => 'Beta GmbH']);

    $this->actingAs($this->admin, 'admin');

    Livewire::test(Organizations::class)
        ->assertSee('ACME')
        ->assertSee('Beta GmbH')
        ->call('confirmBlock', $organization->id)
        ->assertSee('Soll das Konto von „ACME“ gesperrt werden?')
        ->call('block')
        ->assertSee('von Ada Admin')
        ->set('status', 'blocked')
        ->assertSee('ACME')
        ->assertDontSee('Beta GmbH');

    $organization->refresh();
    expect($organization->isBlocked())->toBeTrue()
        ->and($organization->blocked_by)->toBe($this->admin->id);

    Livewire::test(Organizations::class)->call('unblock', $organization->id);

    expect($organization->refresh()->isBlocked())->toBeFalse();
});

test('organisations are found by name or email address', function (): void {
    Organization::factory()->create(['name' => 'ACME', 'email' => 'jobs@acme.example']);
    Organization::factory()->create(['name' => 'Beta GmbH']);

    $this->actingAs($this->admin, 'admin');

    Livewire::test(Organizations::class)
        ->set('search', 'acme.example')
        ->assertSee('ACME')
        ->assertDontSee('Beta GmbH');
});

test('only administrators manage organisations', function (): void {
    $this->actingAs(Organization::factory()->create(), 'web')
        ->get(route('admin.organizations'))
        ->assertRedirect(route('admin.login'));
});

test('a blocked organisation cannot log in, but is only told so with the right password', function (): void {
    $organization = Organization::factory()->create(['email' => 'jobs@acme.example']);
    $organization->block($this->admin);

    $this->post('/login', ['email' => 'jobs@acme.example', 'password' => 'wrong'])
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->post('/login', ['email' => 'jobs@acme.example', 'password' => 'password'])
        ->assertSessionHasErrors(['email' => __('messages.account_blocked')]);

    $this->assertGuest('web');
});

test('a logged in organisation is logged out as soon as it is blocked', function (): void {
    $organization = Organization::factory()->create();
    $this->actingAs($organization, 'web');
    $this->get(route('jobs.mine'))->assertOk();

    $organization->block($this->admin);

    $this->get(route('jobs.mine'))->assertRedirect(route('login'));
    $this->assertGuest('web');
    $this->get(route('login'))->assertSee('Ihr Konto wurde gesperrt.');
    // told once only
    $this->get(route('login'))->assertDontSee('Ihr Konto wurde gesperrt.');
});

test('an administrator logged in in the same browser stays logged in', function (): void {
    $organization = Organization::factory()->create();
    $organization->block($this->admin);

    $this->actingAs($organization, 'web')->actingAs($this->admin, 'admin')
        ->get(route('admin.organizations'))
        ->assertOk();

    $this->assertGuest('web');
    $this->assertAuthenticated('admin');
});

test('the offers of a blocked organisation are hidden from visitors, but not from administrators', function (): void {
    $organization = Organization::factory()->create();
    $jobOffer = JobOffer::factory()->for($organization)->approved()->create(['title' => 'Hidden offer', 'language' => 'de']);
    JobOffer::factory()->approved()->create(['title' => 'Other offer', 'language' => 'de']);
    $organization->block($this->admin);

    $this->get('/')->assertSee('Other offer')->assertDontSee('Hidden offer');
    $this->get(route('feed'))->assertSee('Other offer')->assertDontSee('Hidden offer');
    $this->get(route('jobs.show', $jobOffer))->assertNotFound();

    $this->actingAs($this->admin, 'admin')
        ->get(route('jobs.show', $jobOffer))
        ->assertOk()
        ->assertSee(__('messages.preview_organization_blocked'));

    $organization->unblock();
    $this->get('/')->assertSee('Hidden offer');
});

test('the administration of job offers marks blocked organisations', function (): void {
    $organization = Organization::factory()->create();
    JobOffer::factory()->for($organization)->create();
    $organization->block($this->admin);

    $this->actingAs($this->admin, 'admin')
        ->get(route('admin.jobs'))
        ->assertSee(__('messages.blocked'));
});
