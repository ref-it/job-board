<?php

use App\Models\Admin;
use App\Models\Organization;

$pages = [
    'start' => '/',
    'imprint' => '/imprint',
    'privacy' => '/privacy',
    'accessibility' => '/accessibility',
];

$adminPages = [
    'admin jobs' => '/admin/jobs',
    'admin courses' => '/admin/courses',
    'admin categories' => '/admin/categories',
    'admin organizations' => '/admin/organizations',
    'admin start info' => '/admin/info/start',
    'admin legal info' => '/admin/info/legal',
];

it('renders the :dataset page', function (string $url, string $locale): void {
    $this->withSession(['language' => $locale])
        ->get($url)
        ->assertOk()
        ->assertSee(config('app.name'));
})->with($pages)->with(['de', 'en']);

it('renders the :dataset administration page', function (string $url, string $locale): void {
    $this->actingAs(Admin::factory()->create(), 'admin')
        ->withSession(['language' => $locale])
        ->get($url)
        ->assertOk()
        ->assertSee(config('app.name'));
})->with($adminPages)->with(['de', 'en']);

it('renders the submit page', function (string $locale): void {
    $this->actingAs(Organization::factory()->create())
        ->withSession(['language' => $locale])
        ->get('/jobs/submit')
        ->assertOk()
        ->assertSee(config('app.name'));
})->with(['de', 'en']);

it('shows the german start text for german visitors', function (): void {
    setPageText('start', '<p>Herzlich willkommen</p>', '<p>Welcome to the job portal</p>');

    $this->withSession(['language' => 'de'])
        ->get('/')
        ->assertSee('Herzlich willkommen');
});

it('shows the english start text for english visitors', function (): void {
    setPageText('start', '<p>Herzlich willkommen</p>', '<p>Welcome to the job portal</p>');

    $this->withSession(['language' => 'en'])
        ->get('/')
        ->assertSee('Welcome to the job portal');
});

it('shows the information about the app in the administration only, the source code everywhere', function (): void {
    foreach (['/', '/register'] as $url) {
        $this->withSession(['language' => 'de'])->get($url)->assertOk()->assertDontSee('Über die Jobbörse')->assertSee('https://github.com/ref-it/job-board');
    }

    $this->actingAs(Admin::factory()->create(), 'admin')
        ->withSession(['language' => 'de'])
        ->get('/admin/jobs')
        ->assertOk()
        ->assertSee('Über die Jobbörse')
        ->assertSee('EUPL');
});
