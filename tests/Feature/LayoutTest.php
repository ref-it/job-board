<?php

use App\Models\Admin;
use App\Models\JobOffer;
use App\Models\Organization;

beforeEach(function (): void {
    $this->withSession(['language' => 'de']);
});

test('the public pages have the footer with the operator instead of the sidebar', function (): void {
    config(['jobs.operator' => [
        'name' => 'Studierendenrat Musterstadt',
        'address' => "Haus A\nPostfach 1\n12345 Musterstadt",
        'url' => 'https://www.stura.example/',
    ]]);

    $this->get('/')
        ->assertOk()
        ->assertSee('public-layout', false)
        ->assertDontSee('<ui-sidebar', false)
        ->assertSee('<footer', false)
        ->assertSee('Studierendenrat Musterstadt')
        ->assertSee('Haus A<br />', false)
        ->assertSee('stura.example')
        ->assertSee(route('imprint'))
        ->assertSee(route('privacy'))
        ->assertSee(route('accessibility'));
});

test('without an operator the footer leaves it out - the operator is not the app', function (): void {
    config(['jobs.operator' => ['name' => null, 'address' => null, 'url' => null], 'jobs.contact_email' => null]);

    $this->get('/')
        ->assertOk()
        ->assertSee('<footer', false)
        ->assertDontSee('&copy; '.date('Y').' '.e(config('app.name')), false);
});

test('the footer offers organisations their own offers once logged in', function (): void {
    $this->get('/')->assertSee(route('login'))->assertDontSee(route('jobs.mine'));

    $this->actingAs(Organization::factory()->create(), 'web')
        ->get('/')
        ->assertSee(route('jobs.mine'));
});

test('the administration keeps its sidebar and has no footer', function (): void {
    $this->actingAs(Admin::factory()->create(), 'admin')
        ->get(route('admin.jobs'))
        ->assertOk()
        ->assertSee('<ui-sidebar', false)
        ->assertDontSee('public-layout', false)
        ->assertDontSee('<footer', false);
});

test('the start page shows its title and the filters with a search button', function (): void {
    JobOffer::factory()->approved()->create(['language' => 'de', 'title' => 'Werkstudent:in Webentwicklung']);

    $this->get('/')
        ->assertSee('Jobbörse')
        ->assertSee('Was suchst du?')
        ->assertSee('wire:submit="applyFilters"', false)
        ->assertSee('1 Angebot')
        ->assertSee('Suchen Sie Verstärkung?')
        ->assertSee('Werkstudent:in Webentwicklung');
});
