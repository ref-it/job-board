<?php

use App\Models\Category;
use App\Models\Course;
use App\Models\JobOffer;
use App\Models\Organization;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    // the example logos
    Storage::fake();
});

test('the example data covers every state of a job offer', function (): void {
    $this->seed(DatabaseSeeder::class);

    $statuses = JobOffer::all()->map(fn (JobOffer $jobOffer): string => $jobOffer->status())->unique()->sort()->values()->all();

    expect($statuses)->toBe(['expired', 'pending', 'published', 'scheduled'])
        ->and(JobOffer::published()->count())->toBeGreaterThan(5)
        ->and(JobOffer::where('featured', true)->exists())->toBeTrue()
        ->and(JobOffer::whereNull('categories')->exists())->toBeFalse()
        ->and(Course::count())->toBe(18)
        ->and(Category::count())->toBe(7);
});

test('the example organisations can log in and manage their offers', function (): void {
    $this->seed(DatabaseSeeder::class);

    $organization = Organization::where('email', 'test@example.com')->sole();
    expect($organization->hasVerifiedEmail())->toBeTrue();

    $this->post('/login', ['email' => 'test@example.com', 'password' => 'password']);
    $this->assertAuthenticatedAs($organization);

    $this->get(route('jobs.mine'))->assertOk()->assertSee('Werkstudent:in Embedded Software');
});

test('the start page shows the published example offers', function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->get('/')
        ->assertOk()
        ->assertSee('Praktikum Optikdesign und Simulation')
        ->assertDontSee('Praktikum DevOps und Cloud-Infrastruktur') // waiting for approval
        ->assertDontSee('Ferienjob Montage'); // expired
});

test('seeding twice creates no duplicates', function (): void {
    $this->seed(DatabaseSeeder::class);
    $counts = [Organization::count(), JobOffer::count(), Category::count(), Course::count()];

    $this->seed(DatabaseSeeder::class);

    expect([Organization::count(), JobOffer::count(), Category::count(), Course::count()])->toBe($counts);
});
