<?php

use App\Livewire\Admin\Categories;
use App\Livewire\Admin\Courses;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Course;
use App\Models\JobOffer;
use App\Models\Organization;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(Admin::factory()->create(), 'admin');
});

test('entries are added with a german and an optional english title', function (string $component, string $model): void {
    Livewire::test($component)
        ->call('add')
        ->set('titleDe', 'Werkstudium')
        ->set('titleEn', 'Working student')
        ->call('save')
        ->assertHasNoErrors();

    Livewire::test($component)
        ->call('add')
        ->set('titleDe', 'Minijob')
        ->call('save');

    expect($model::all()->pluck('title')->all())->toBe([
        ['de' => 'Werkstudium', 'en' => 'Working student'],
        ['de' => 'Minijob'],
    ]);
})->with([
    'categories' => [Categories::class, Category::class],
    'degree programmes' => [Courses::class, Course::class],
]);

test('the german title is required', function (string $component): void {
    Livewire::test($component)
        ->call('add')
        ->set('titleEn', 'Only english')
        ->call('save')
        ->assertHasErrors('titleDe');
})->with([Categories::class, Courses::class]);

test('entries are edited', function (): void {
    $category = Category::create(['title' => ['de' => 'Praktikum']]);

    Livewire::test(Categories::class)
        ->call('edit', $category->id)
        ->assertSet('titleDe', 'Praktikum')
        ->set('titleEn', 'Internship')
        ->call('save');

    expect($category->refresh()->title)->toBe(['de' => 'Praktikum', 'en' => 'Internship']);
});

test('the list shows how many job offers use an entry', function (): void {
    $category = Category::create(['title' => ['de' => 'Praktikum']]);
    $course = Course::create(['title' => ['de' => 'Informatik']]);
    JobOffer::factory()->count(2)->create(['categories' => [$category->id], 'courses' => [$course->id]]);

    expect(Livewire::test(Categories::class)->viewData('entries')->first()['usage'])->toBe(2)
        ->and(Livewire::test(Courses::class)->viewData('entries')->first()['usage'])->toBe(2);
});

test('deleting a category removes it from the job offers', function (): void {
    $category = Category::create(['title' => ['de' => 'Praktikum']]);
    $jobOffer = JobOffer::factory()->create(['categories' => [$category->id]]);

    $component = Livewire::test(Categories::class)->call('confirmDelete', $category->id);
    expect($component->viewData('deletingUsage'))->toBe(1);
    $component->call('delete');

    expect(Category::count())->toBe(0)
        ->and($jobOffer->refresh()->categories)->toBe([]);
});

test('deleting a degree programme removes only it from the job offers', function (): void {
    $informatics = Course::create(['title' => ['de' => 'Informatik']]);
    $mathematics = Course::create(['title' => ['de' => 'Mathematik']]);
    $jobOffer = JobOffer::factory()->create(['courses' => [$informatics->id, $mathematics->id]]);

    $component = Livewire::test(Courses::class);
    $component->call('confirmDelete', $informatics->id);
    $component->call('delete');

    expect(Course::pluck('id')->all())->toBe([$mathematics->id])
        ->and($jobOffer->refresh()->courses)->toBe([$mathematics->id]);
});

test('only administrators manage the entries', function (string $url): void {
    auth('admin')->logout();

    $this->get($url)->assertRedirect(route('admin.login'));
    $this->actingAs(Organization::factory()->create(), 'web')->get($url)->assertRedirect(route('admin.login'));
})->with(['/admin/categories', '/admin/courses']);
