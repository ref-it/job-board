<?php

use App\Models\Admin;
use App\Models\Organization;

test('guests are sent to the OpenID Connect login for the administration', function (): void {
    $this->get('/admin/jobs')->assertRedirect(route('admin.login'));
});

test('organisations have no access to the administration', function (): void {
    $this->actingAs(Organization::factory()->create())
        ->get('/admin/jobs')
        ->assertRedirect(route('admin.login'));
});

test('administrators have access to the administration', function (): void {
    $this->actingAs(Admin::factory()->create(), 'admin')
        ->get('/admin/jobs')
        ->assertOk();
});

test('guests and organisations can submit job offers', function (): void {
    $this->get('/jobs/submit')->assertOk();
    $this->actingAs(Organization::factory()->create())->get('/jobs/submit')->assertOk();
});

test('organisations have to verify their email address before submitting job offers', function (): void {
    $this->actingAs(Organization::factory()->unverified()->create())
        ->get('/jobs/submit')
        ->assertRedirect(route('verification.notice'))
        ->assertSessionHas('url.intended', route('jobs.submit'));
});

test('organisations have to verify their email address before managing their job offers', function (): void {
    $this->actingAs(Organization::factory()->unverified()->create())
        ->get('/jobs/mine')
        ->assertRedirect(route('verification.notice'));
});

test('guests are sent to the local login to manage job offers', function (): void {
    $this->get('/jobs/mine')->assertRedirect(route('login'));
});

test('administrators are not taken for organisations', function (): void {
    $this->actingAs(Admin::factory()->create(), 'admin')
        ->get('/jobs/mine')
        ->assertRedirect(route('login'));
});
