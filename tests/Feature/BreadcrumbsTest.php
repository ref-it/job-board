<?php

use App\Models\Admin;
use App\Models\JobOffer;
use App\Models\Organization;

beforeEach(function (): void {
    $this->withSession(['language' => 'de']);
});

test('the public pages have no trail', function (): void {
    $jobOffer = JobOffer::factory()->approved()->create(['title' => 'Werkstudent:in Webentwicklung']);

    $this->get('/')->assertDontSee('Brotkrümelnavigation');
    $this->get(route('jobs.show', $jobOffer))->assertSee('Werkstudent:in Webentwicklung')->assertDontSee('Brotkrümelnavigation');
    $this->get(route('login'))->assertDontSee('Brotkrümelnavigation');
});

test('neither has editing the own offers', function (): void {
    $organization = Organization::factory()->create();
    $jobOffer = JobOffer::factory()->for($organization)->create(['title' => 'Praktikum Marketing']);

    $this->actingAs($organization, 'web')
        ->get(route('jobs.edit', $jobOffer))
        ->assertSee('Praktikum Marketing')
        ->assertDontSee('Brotkrümelnavigation');
});

test('the administration has its own trail', function (): void {
    $this->actingAs(Admin::factory()->create(), 'admin')
        ->get(route('admin.organizations'))
        ->assertSeeInOrder(['Brotkrümelnavigation', route('admin.jobs'), 'Verwaltung', 'Unternehmen'], false);
});

test('error pages in the administration show the error as the trail', function (): void {
    $this->actingAs(Admin::factory()->create(), 'admin')
        ->get('/admin/unknown')
        ->assertNotFound()
        ->assertSeeInOrder(['Brotkrümelnavigation', 'aria-current="page"', 'Seite nicht gefunden'], false);
});

test('public error pages show the error without a trail', function (): void {
    $this->get('/jobs/12345')
        ->assertNotFound()
        ->assertSee('Seite nicht gefunden')
        ->assertDontSee('Brotkrümelnavigation');
});
