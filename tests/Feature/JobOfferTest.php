<?php

use App\Livewire\Jobs\EditOffer;
use App\Livewire\Jobs\MyOffers;
use App\Livewire\Jobs\SubmitOffer;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Course;
use App\Models\JobOffer;
use App\Models\Organization;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->organization = Organization::factory()->create(['name' => 'ACME GmbH']);
    $this->actingAs($this->organization);
});

test('an organisation submits a job offer that awaits approval', function (): void {
    fillJobOffer(Livewire::test(SubmitOffer::class))
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('jobs.mine'));

    $jobOffer = JobOffer::sole();
    expect($jobOffer->organization_id)->toBe($this->organization->id)
        ->and($jobOffer->title)->toBe('Werkstudent:in Webentwicklung')
        ->and($jobOffer->approved)->toBeFalse()
        ->and($jobOffer->status())->toBe(JobOffer::STATUS_PENDING)
        ->and($jobOffer->link)->toBeNull();
});

test('the rich text is cleaned before it is stored', function (): void {
    fillJobOffer(Livewire::test(SubmitOffer::class), [
        'description' => longText().'<script>alert(1)</script><p onclick="steal()"><strong>bold</strong></p>',
    ])->call('save')->assertHasNoErrors();

    expect(JobOffer::sole()->description)
        ->not->toContain('<script>')
        ->not->toContain('onclick')
        ->toContain('<strong>bold</strong>');
});

test('descriptions need 100 visible characters, markup does not count', function (): void {
    fillJobOffer(Livewire::test(SubmitOffer::class), [
        'description' => '<p><strong>'.str_repeat('<em></em>', 50).'short</strong></p>',
    ])->call('save')->assertHasErrors(['form.description']);

    expect(JobOffer::count())->toBe(0);
});

test('required fields and dates are validated', function (): void {
    Livewire::test(SubmitOffer::class)
        ->set('form.published_from', today()->subDay()->format('Y-m-d'))
        ->set('form.published_until', today()->subDays(2)->format('Y-m-d'))
        ->call('save')
        ->assertHasErrors(['form.title', 'form.description', 'form.published_from', 'form.published_until', 'form.contact_person', 'form.contact_email']);
});

test('category and degree programmes are required once they exist', function (): void {
    $category = Category::create(['title' => ['de' => 'Werkstudium', 'en' => 'Working student']]);
    $course = Course::create(['title' => ['de' => 'Informatik', 'en' => 'Computer Science']]);

    fillJobOffer(Livewire::test(SubmitOffer::class))
        ->call('save')
        ->assertHasErrors(['form.categories', 'form.courses']);

    fillJobOffer(Livewire::test(SubmitOffer::class), ['categories' => [(string) $category->id], 'courses' => [(string) $course->id]])
        ->call('save')
        ->assertHasNoErrors();

    expect(JobOffer::sole()->courses)->toBe([$course->id]);
});

test('an organisation sees only its own job offers', function (): void {
    JobOffer::factory()->for($this->organization)->create(['title' => 'Mine']);
    JobOffer::factory()->create(['title' => 'Someone else\'s']);

    Livewire::test(MyOffers::class)
        ->assertSee('Mine')
        ->assertDontSee('Someone else\'s');
});

test('an organisation edits its job offer while it waits for approval', function (): void {
    $jobOffer = JobOffer::factory()->for($this->organization)->create();

    Livewire::test(EditOffer::class, ['jobOffer' => $jobOffer])
        ->assertSet('form.title', $jobOffer->title)
        ->set('form.title', 'Changed title')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('jobs.mine'));

    expect($jobOffer->refresh()->title)->toBe('Changed title')
        ->and($jobOffer->approved)->toBeFalse();
});

test('an approved offer can no longer be edited, its status is still shown', function (): void {
    config(['jobs.notification_email' => 'jobboerse@example.org']);
    $jobOffer = JobOffer::factory()->for($this->organization)->create(['published_from' => today()->subWeek()]);
    $jobOffer->approve(Admin::factory()->create());

    $this->withSession(['language' => 'de'])
        ->get(route('jobs.edit', $jobOffer))
        ->assertOk()
        ->assertSee('Veröffentlicht')
        ->assertSee('Freigegebene Job-Angebote können nicht mehr bearbeitet werden.')
        ->assertSee('jobboerse@example.org')
        ->assertDontSee('wire:model="form.title"', false);

    Livewire::test(EditOffer::class, ['jobOffer' => $jobOffer])
        ->set('form.title', 'Changed title')
        ->call('save')
        ->assertForbidden();

    expect($jobOffer->refresh()->title)->not->toBe('Changed title');
});

test('my job offers offer editing only until the approval', function (): void {
    app()->setLocale('de');
    JobOffer::factory()->for($this->organization)->create(['title' => 'Pending offer']);
    JobOffer::factory()->for($this->organization)->approved()->create(['title' => 'Approved offer']);

    $text = strip_tags(Livewire::test(MyOffers::class)->html());

    // one "edit" button for the pending offer, a "status" one for the approved
    expect(substr_count($text, 'Bearbeiten'))->toBe(1)
        ->and(substr_count($text, 'Status'))->toBe(2);
});
test('optional fields that are empty in the database can be edited', function (): void {
    $jobOffer = JobOffer::factory()->for($this->organization)->create(['salary' => null, 'courses' => null]);

    Livewire::test(EditOffer::class, ['jobOffer' => $jobOffer])
        ->assertSet('form.salary', '')
        ->assertSet('form.courses', [])
        ->set('form.salary', '15 € / Stunde')
        ->call('save')
        ->assertHasNoErrors();

    expect($jobOffer->refresh()->salary)->toBe('15 € / Stunde');
});

test('an organisation cannot edit the job offers of others', function (): void {
    $jobOffer = JobOffer::factory()->create();

    $this->get(route('jobs.edit', $jobOffer))->assertForbidden();
});

test('an organisation deletes its job offer after confirming', function (): void {
    $jobOffer = JobOffer::factory()->for($this->organization)->create();

    Livewire::test(MyOffers::class)
        ->call('confirmDelete', $jobOffer->id)
        ->assertSet('deleting', $jobOffer->id)
        ->call('delete');

    expect(JobOffer::count())->toBe(0);
});

test('an organisation cannot delete the job offers of others', function (): void {
    $jobOffer = JobOffer::factory()->create();

    Livewire::test(MyOffers::class)
        ->call('confirmDelete', $jobOffer->id)
        ->assertForbidden();

    expect(JobOffer::count())->toBe(1);
});

test('deleting an organisation deletes its job offers', function (): void {
    JobOffer::factory()->for($this->organization)->create();

    $this->organization->delete();

    expect(JobOffer::count())->toBe(0);
});

test('the pages for managing job offers render', function (): void {
    $jobOffer = JobOffer::factory()->for($this->organization)->create();

    $this->get(route('jobs.mine'))->assertOk()->assertSee($jobOffer->title);
    $this->get(route('jobs.edit', $jobOffer))->assertOk();
});

test('the language of the offer is chosen, defaulting to the one of the form', function (): void {
    app()->setLocale('en');

    $component = Livewire::test(SubmitOffer::class)->assertSet('form.language', 'en');
    fillJobOffer($component, ['language' => 'de'])->call('save')->assertHasNoErrors();
    expect(JobOffer::sole()->language)->toBe('de');

    fillJobOffer(Livewire::test(SubmitOffer::class), ['language' => 'fr'])->call('save')->assertHasErrors(['form.language']);
});

test('the language of the offer is told to browsers and screen readers', function (): void {
    $jobOffer = JobOffer::factory()->for($this->organization)->approved()->create(['language' => 'en', 'title' => 'Working student']);

    $this->withSession(['language' => 'de'])->get(route('jobs.show', $jobOffer))
        ->assertSee('lang="en"', false)
        ->assertSee('English');

    // on the overview, a flag tells offers in another language than the page
    $this->withSession(['language' => 'de'])->get('/?languages[]=de&languages[]=en')->assertSee('Job-Angebot auf English');
    $this->withSession(['language' => 'en'])->get('/')->assertSee('Working student')->assertDontSee('Job offer in English');
});

test('an offer can be in several categories', function (): void {
    $internship = Category::create(['title' => ['de' => 'Praktikum']]);
    $thesis = Category::create(['title' => ['de' => 'Abschlussarbeit']]);
    Course::create(['title' => ['de' => 'Informatik']]);

    fillJobOffer(Livewire::test(SubmitOffer::class), [
        'categories' => [(string) $internship->id, (string) $thesis->id],
        'courses' => [(string) Course::sole()->id],
    ])->call('save')->assertHasNoErrors();

    $jobOffer = JobOffer::sole();
    expect($jobOffer->categories)->toBe([$internship->id, $thesis->id]);

    $jobOffer->approve(Admin::factory()->create());
    $this->withSession(['language' => 'de'])->get(route('jobs.show', $jobOffer))->assertSee('Praktikum')->assertSee('Abschlussarbeit');
});

test('the place of an offer is located for the map when it is saved or changed', function (): void {
    fakePlaces(['Ilmenau' => [50.6838, 10.9195]]);

    fillJobOffer(Livewire::test(SubmitOffer::class), ['place' => 'Ilmenau'])
        ->call('save')
        ->assertHasNoErrors();

    $jobOffer = $this->organization->jobOffers()->sole();
    expect($jobOffer->coordinates())->toBe([10.9195, 50.6838]);

    $jobOffer->forceFill(['approved' => true])->save();
    // loaded only after consent
    $this->withSession(['language' => 'de'])
        ->get(route('jobs.show', $jobOffer))
        ->assertSee('jobMap', false)
        ->assertSee('Die Karte wird von OpenFreeMap geladen.')
        ->assertSee('Karten immer anzeigen')
        ->assertSee('https://openfreemap.org/privacy/');

    // not found: no map
    $jobOffer->forceFill(['approved' => false])->save();
    Livewire::test(EditOffer::class, ['jobOffer' => $jobOffer])
        ->set('form.place', 'Nirgendwo')
        ->call('save')
        ->assertHasNoErrors();
    expect($jobOffer->refresh()->coordinates())->toBeNull();
});

test('the form has no map', function (): void {
    $this->get(route('jobs.submit'))->assertOk()->assertDontSee('jobMap', false);
});

test('without coordinates or map style there is no map on the offer', function (): void {
    $jobOffer = JobOffer::factory()->approved()->create(['latitude' => null, 'longitude' => null]);
    $this->get(route('jobs.show', $jobOffer))->assertDontSee('jobMap', false);

    // without a name, the host of the map service
    $jobOffer->forceFill(['latitude' => 50.68, 'longitude' => 10.93])->save();
    config(['jobs.map.provider' => null]);
    $this->withSession(['language' => 'de'])->get(route('jobs.show', $jobOffer))->assertSee('Die Karte wird von tiles.openfreemap.org geladen.');

    config(['jobs.map.style' => null]);
    $jobOffer->forceFill(['latitude' => 50.68, 'longitude' => 10.93])->save();
    $this->get(route('jobs.show', $jobOffer))->assertDontSee('jobMap', false);
});

test('the organisation that submitted an offer finds a button to edit it on the offer', function (): void {
    $own = JobOffer::factory()->for($this->organization)->approved()->create();
    $other = JobOffer::factory()->approved()->create();

    $this->get(route('jobs.show', $own))->assertSee(route('jobs.edit', $own));
    $this->get(route('jobs.show', $other))->assertDontSee(route('jobs.edit', $other));

    auth('web')->logout();
    $this->get(route('jobs.show', $own))->assertDontSee(route('jobs.edit', $own));
});

test('a new offer is visible for a month by default', function (): void {
    Livewire::test(SubmitOffer::class)
        ->assertSet('form.published_from', today()->format('Y-m-d'))
        ->assertSet('form.published_until', today()->addMonth()->format('Y-m-d'));
});
