<?php

use App\Livewire\Start;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Course;
use App\Models\JobOffer;
use App\Models\Organization;
use Livewire\Livewire;

beforeEach(function (): void {
    // the overview starts with the offers in the language of the page
    app()->setLocale('de');
});

test('the old job offers page leads to the start page', function (): void {
    $this->get('/jobs')->assertRedirect('/');
});

test('only approved offers within their visibility period are listed', function (): void {
    JobOffer::factory()->approved()->create(['title' => 'Visible offer']);
    JobOffer::factory()->create(['title' => 'Pending offer']);
    JobOffer::factory()->approved()->create(['title' => 'Future offer', 'published_from' => today()->addDay()]);
    JobOffer::factory()->approved()->create(['title' => 'Expired offer', 'published_from' => today()->subMonth(), 'published_until' => today()->subDay()]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Visible offer')
        ->assertDontSee('Pending offer')
        ->assertDontSee('Future offer')
        ->assertDontSee('Expired offer');
});

test('offers are filtered by title or company', function (): void {
    JobOffer::factory()->for(Organization::factory()->create(['name' => 'ACME']))->approved()->create(['title' => 'Werkstudent Webentwicklung']);
    JobOffer::factory()->for(Organization::factory()->create(['name' => 'Webagentur']))->approved()->create(['title' => 'Praktikum Marketing']);
    JobOffer::factory()->for(Organization::factory()->create(['name' => 'TU Ilmenau']))->approved()->create(['title' => 'Tutor Mathematik']);

    Livewire::test(Start::class)
        ->set('search', 'web')
        ->assertSee('Werkstudent Webentwicklung')
        ->assertSee('Praktikum Marketing')
        ->assertDontSee('Tutor Mathematik');
});

test('offers are filtered by category, degree programme, place and remote work', function (): void {
    $internship = Category::create(['title' => ['de' => 'Praktikum']]);
    $workingStudent = Category::create(['title' => ['de' => 'Werkstudium']]);
    $computerScience = Course::create(['title' => ['de' => 'Informatik']]);
    $mathematics = Course::create(['title' => ['de' => 'Mathematik']]);

    JobOffer::factory()->approved()->create(['title' => 'Offer A', 'categories' => [$internship->id], 'courses' => [$computerScience->id], 'place' => 'Ilmenau', 'remote' => true]);
    JobOffer::factory()->approved()->create(['title' => 'Offer B', 'categories' => [$workingStudent->id], 'courses' => [$mathematics->id], 'place' => 'Erfurt']);
    JobOffer::factory()->approved()->create(['title' => 'Offer C', 'place' => 'Jena']);

    Livewire::test(Start::class)->set('categories', [(string) $internship->id])->assertSee('Offer A')->assertDontSee('Offer B');
    Livewire::test(Start::class)->set('categories', [(string) $internship->id, (string) $workingStudent->id])->assertSee('Offer A')->assertSee('Offer B')->assertDontSee('Offer C');
    Livewire::test(Start::class)->set('courses', [(string) $mathematics->id])->assertSee('Offer B')->assertDontSee('Offer A');
    Livewire::test(Start::class)->set('courses', [(string) $mathematics->id, (string) $computerScience->id])->assertSee('Offer A')->assertSee('Offer B');
    Livewire::test(Start::class)->set('place', 'ilm')->assertSee('Offer A')->assertDontSee('Offer B');
    Livewire::test(Start::class)->set('remote', true)->assertSee('Offer A')->assertDontSee('Offer B');
});

test('the filters can be reset', function (): void {
    JobOffer::factory()->approved()->create(['title' => 'Some offer']);

    Livewire::test(Start::class)
        ->set('search', 'nothing matches this')
        ->assertDontSee('Some offer')
        ->assertSee('data-flux-callout', false)
        ->call('resetFilters')
        ->assertSet('search', '')
        ->assertSee('Some offer');
});

test('a published offer is shown to everybody, with its rich text cleaned', function (): void {
    $jobOffer = JobOffer::factory()->approved()->create([
        // stored before cleaning existed, e.g. written directly to the database
        'description' => '<p>Visible <strong>text</strong></p><script>alert(1)</script>',
    ]);

    $this->get(route('jobs.show', $jobOffer))
        ->assertOk()
        ->assertSee($jobOffer->title)
        ->assertSee('<strong>text</strong>', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

test('contact data is shown only if the organisation wants it published', function (): void {
    $hidden = JobOffer::factory()->approved()->create(['contact_email' => 'hidden@example.org']);
    $public = JobOffer::factory()->approved()->create(['contact_email' => 'public@example.org', 'contact_public' => true]);

    $this->get(route('jobs.show', $hidden))->assertDontSee('hidden@example.org');
    $this->get(route('jobs.show', $public))->assertSee('public@example.org');
});

test('an unpublished offer is hidden from visitors and other organisations', function (): void {
    $jobOffer = JobOffer::factory()->create();

    $this->get(route('jobs.show', $jobOffer))->assertNotFound();
    $this->actingAs(Organization::factory()->create())->get(route('jobs.show', $jobOffer))->assertNotFound();
});

test('an unpublished offer can be previewed by its organisation and by administrators', function (): void {
    $organization = Organization::factory()->create();
    $jobOffer = JobOffer::factory()->for($organization)->create();

    $this->actingAs($organization)->get(route('jobs.show', $jobOffer))->assertOk();
    $this->actingAs(Admin::factory()->create(), 'admin')->get(route('jobs.show', $jobOffer))->assertOk();
});

test('a notice is shown while there are no job offers', function (): void {
    $this->withSession(['language' => 'de'])
        ->get('/')
        ->assertSee('Derzeit gibt es keine Job-Angebote.')
        ->assertSee('data-flux-callout', false)
        ->assertDontSee('keine Angebote');
});

test('the category and degree programme filters are shown even before any exist', function (): void {
    $this->withSession(['language' => 'de'])
        ->get('/')
        ->assertSee('Noch keine Kategorien angelegt')
        ->assertSee('Noch keine Studiengänge angelegt');
});

test('the badges of an offer lead to the overview filtered by them', function (): void {
    $internship = Category::create(['title' => ['de' => 'Praktikum']]);
    $physics = Course::create(['title' => ['de' => 'Technische Physik']]);
    $jobOffer = JobOffer::factory()->approved()->create(['categories' => [$internship->id], 'courses' => [$physics->id]]);
    JobOffer::factory()->approved()->create(['title' => 'Unrelated offer']);

    $categoryUrl = route('start', ['categories' => [(string) $internship->id]]);
    $courseUrl = route('start', ['courses' => [(string) $physics->id]]);

    $this->get(route('jobs.show', $jobOffer))
        ->assertSee('href="'.e($categoryUrl).'"', false)
        ->assertSee('href="'.e($courseUrl).'"', false);

    $this->get($categoryUrl)->assertSee($jobOffer->title)->assertDontSee('Unrelated offer');
    $this->get($courseUrl)->assertSee($jobOffer->title)->assertDontSee('Unrelated offer');
});

test('the links of the company are buttons with the logo of the platform', function (): void {
    $organization = Organization::factory()->create([
        'website' => 'example.org',
        'xing' => 'acme',
        'instagram' => 'acme',
        'mastodon' => 'https://social.example/@acme',
    ]);
    $jobOffer = JobOffer::factory()->for($organization)->approved()->create();

    $html = $this->get(route('jobs.show', $jobOffer))->assertOk()->getContent();

    expect($html)
        ->toContain('href="https://example.org"')
        ->toContain('href="https://www.xing.com/pages/acme"')
        ->toContain('href="https://www.instagram.com/acme"')
        ->toContain('href="https://social.example/@acme"')
        ->toContain('<path d="M18.188 0c') // the Xing logo
        ->not->toContain('linkedin.com');
});

test('the overview starts with the offers in the language of the page', function (): void {
    JobOffer::factory()->approved()->create(['title' => 'Deutsches Angebot', 'language' => 'de']);
    JobOffer::factory()->approved()->create(['title' => 'English offer', 'language' => 'en']);

    $this->withSession(['language' => 'de'])->get('/')->assertSee('Deutsches Angebot')->assertDontSee('English offer');
    $this->withSession(['language' => 'en'])->get('/')->assertSee('English offer')->assertDontSee('Deutsches Angebot');

    app()->setLocale('de');
    Livewire::test(Start::class)
        ->assertSet('languages', ['de'])
        ->set('languages', ['de', 'en'])
        ->assertSee('Deutsches Angebot')->assertSee('English offer')
        ->set('languages', [])
        ->assertSee('Deutsches Angebot')->assertSee('English offer')
        ->call('resetFilters')
        ->assertSet('languages', ['de'])
        ->assertDontSee('English offer');
});

/**
 * @return list<string> the titles of the items of the feed
 */
function feedTitles(string $xml): array
{
    $feed = simplexml_load_string($xml);
    if ($feed === false) {
        throw new RuntimeException('The feed is no valid XML.');
    }

    return array_values(array_map(fn (SimpleXMLElement $title): string => (string) $title, $feed->xpath('//item/title') ?: []));
}

test('the feed lists the published offers and takes the filters of the overview', function (): void {
    $internship = Category::create(['title' => ['de' => 'Praktikum']]);
    JobOffer::factory()->approved()->create(['title' => 'Praktikum & mehr', 'categories' => [$internship->id]]);
    JobOffer::factory()->approved()->create(['title' => 'English offer', 'language' => 'en']);
    JobOffer::factory()->create(['title' => 'Pending offer']);

    $response = $this->get(route('feed'))->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');
    $titles = feedTitles((string) $response->getContent());
    expect($titles)->toHaveCount(2)
        ->and(implode(' ', $titles))->toContain('Praktikum & mehr')->toContain('English offer')->not->toContain('Pending offer');

    expect(feedTitles((string) $this->get(route('feed', ['categories' => [$internship->id], 'languages' => ['de']]))->getContent()))->toHaveCount(1);

    $this->get(route('feed', ['languages' => ['xx']]))->assertBadRequest();
});

test('every page points feed readers to the feed', function (): void {
    $this->get('/')->assertSee('type="application/rss+xml"', false)->assertSee(route('feed'), false);
});

test('an offer in several categories is found by each of them', function (): void {
    $internship = Category::create(['title' => ['de' => 'Praktikum']]);
    $thesis = Category::create(['title' => ['de' => 'Abschlussarbeit']]);
    $minijob = Category::create(['title' => ['de' => 'Minijob']]);
    JobOffer::factory()->approved()->create(['title' => 'Both', 'categories' => [$internship->id, $thesis->id]]);

    Livewire::test(Start::class)->set('categories', [(string) $internship->id])->assertSee('Both');
    Livewire::test(Start::class)->set('categories', [(string) $thesis->id])->assertSee('Both');
    Livewire::test(Start::class)->set('categories', [(string) $minijob->id])->assertDontSee('Both');
});

test('the offers are split into pages of twenty, going back to the first one when filtering', function (): void {
    JobOffer::factory()->count(25)->approved()->sequence(fn ($sequence): array => [
        'title' => sprintf('Angebot %02d', $sequence->index + 1),
        'published_from' => today()->subDays($sequence->index),
        'language' => 'de',
    ])->create();

    Livewire::test(Start::class)
        ->assertSee('Angebot 20')
        ->assertDontSee('Angebot 21')
        ->call('gotoPage', 2)
        ->assertSee('Angebot 25')
        ->assertDontSee('Angebot 20')
        ->set('search', 'Angebot')
        ->assertSet('paginators.page', 1)
        ->assertSee('Angebot 01');
});

test('the name of the company leads to the overview with its offers only', function (): void {
    $acme = Organization::factory()->create(['name' => 'ACME']);
    $own = JobOffer::factory()->for($acme)->approved()->create(['title' => 'ACME offer', 'language' => 'de']);
    JobOffer::factory()->for($acme)->approved()->create(['title' => 'ACME english offer', 'language' => 'en']);
    JobOffer::factory()->approved()->create(['title' => 'Other offer', 'language' => 'de']);

    $url = route('start', ['organizations' => [(string) $acme->id]]);
    $this->get(route('jobs.show', $own))->assertSee($url, false);

    Livewire::withQueryParams(['organizations' => [(string) $acme->id]])
        ->test(Start::class)
        ->assertSee('Job-Angebote von ACME')
        ->assertSee('ACME offer')
        // the language of the page stays a filter of its own
        ->assertDontSee('ACME english offer')
        ->assertDontSee('Other offer')
        ->call('removeOrganization', (string) $acme->id)
        ->assertDontSee('Job-Angebote von ACME')
        ->assertSee('Other offer');

    $this->get(route('feed', ['organizations' => [$acme->id]]))->assertSee('ACME offer')->assertDontSee('Other offer');
});

test('without matching offers, adjusting the filters is suggested - the language of the page counts as one', function (): void {
    JobOffer::factory()->approved()->create(['title' => 'English offer', 'language' => 'en']);

    Livewire::test(Start::class)
        ->assertSee('Keine Job-Angebote passen zu den Filtern.')
        ->assertSee('Mit anderen Filtereinstellungen findest du weitere Job-Angebote')
        ->assertDontSee('Derzeit gibt es keine Job-Angebote.')
        ->set('languages', [])
        ->assertSee('English offer')
        ->set('search', 'nothing like it')
        ->assertSee('Mit anderen Filtereinstellungen findest du weitere Job-Angebote')
        ->assertSee(__('messages.reset_filters'));
});

test('offers are found within a radius around a place, nearest first, without remote only offers', function (): void {
    fakePlaces(['Ilmenau' => [50.6838, 10.9195]]);

    $offer = fn (string $title, ?float $latitude, ?float $longitude, array $attributes = []) => JobOffer::factory()->approved()->create(['title' => $title, 'language' => 'de', ...$attributes])
        ->forceFill(['latitude' => $latitude, 'longitude' => $longitude])->save();
    $offer('Arnstadt offer', 50.8342, 10.9464, ['place' => 'Arnstadt']);      // ~17 km
    $offer('Ilmenau offer', 50.6860, 10.9140, ['place' => 'Ilmenau']);        // ~0 km
    $offer('Erfurt offer', 50.9787, 11.0328, ['place' => 'Erfurt']);          // ~34 km
    $offer('Berlin offer', 52.5200, 13.4050, ['place' => 'Berlin']);          // ~260 km
    $offer('Remote offer', null, null, ['place' => null, 'remote' => true]);

    $component = Livewire::test(Start::class)
        ->set('place', 'Ilmenau')
        ->set('radius', 25)
        ->assertSee('ca. 17 km')
        ->assertSee('GeoNames')
        ->assertSee('https://www.geonames.org/')
        ->assertDontSee('Erfurt offer')
        ->assertDontSee('Berlin offer')
        ->assertDontSee('Remote offer');
    expect($component->html())->toMatch('/Ilmenau offer.*Arnstadt offer/s');

    $component->set('radius', 50)->assertDontSee('Berlin offer');
    expect($component->html())->toMatch('/Ilmenau offer.*Arnstadt offer.*Erfurt offer/s');

    // without radius by name, as before - the source of the places stays with the field
    $component->set('radius', 0)
        ->assertSee('GeoNames')
        ->assertSee('Ilmenau offer')
        ->assertDontSee('Arnstadt offer');

    $this->get(route('feed', ['place' => 'Ilmenau', 'radius' => 25]))
        ->assertSee('Arnstadt offer')
        ->assertDontSee('Erfurt offer');
});

test('a place not found is searched by name, telling so', function (): void {
    JobOffer::factory()->approved()->create(['title' => 'Somewhere offer', 'place' => 'Nirgendwo', 'language' => 'de']);

    Livewire::test(Start::class)
        ->set('place', 'Nirgendwo')
        ->set('radius', 25)
        ->assertSee('Der Ort wurde nicht gefunden, daher wird nach dem Namen gesucht.')
        ->assertSee('Somewhere offer');
});

test('the offers can be sorted', function (): void {
    JobOffer::factory()->approved()->create(['title' => 'Beta offer', 'language' => 'de', 'published_from' => today()->subDays(1), 'published_until' => today()->addDays(30)]);
    JobOffer::factory()->approved()->create(['title' => 'Alpha offer', 'language' => 'de', 'published_from' => today()->subDays(5), 'published_until' => today()->addDays(3)]);
    JobOffer::factory()->approved()->create(['title' => 'Gamma offer', 'language' => 'de', 'published_from' => today()->subDays(3), 'published_until' => today()->addDays(10)]);

    $component = Livewire::test(Start::class)->assertSee('Sortieren nach');
    expect($component->html())->toMatch('/Beta offer.*Gamma offer.*Alpha offer/s');

    $component->set('sort', 'ending');
    expect($component->html())->toMatch('/Alpha offer.*Gamma offer.*Beta offer/s');

    $component->set('sort', 'title');
    expect($component->html())->toMatch('/Alpha offer.*Beta offer.*Gamma offer/s');

    $component->set('sort', 'title_desc');
    expect($component->html())->toMatch('/Gamma offer.*Beta offer.*Alpha offer/s');

    // the distance needs a radius search: the newest otherwise
    $component->set('sort', 'distance')->assertDontSee('Entfernung');
    expect($component->html())->toMatch('/Beta offer.*Gamma offer.*Alpha offer/s');

    // chosen along with a radius, and given up without
    fakePlaces(['Ilmenau' => [50.6838, 10.9195]]);
    $component->set('sort', 'newest')->set('place', 'Ilmenau')->set('radius', 25)->assertSet('sort', 'distance')
        ->set('radius', 0)->assertSet('sort', 'newest');
});

test('the feed on the start page has the filters applied there, the language included', function (): void {
    $internship = Category::create(['title' => ['de' => 'Praktikum']]);

    $this->withSession(['language' => 'de'])->get('/')
        ->assertSee(e(route('feed', ['languages' => ['de']])), false);

    Livewire::test(Start::class)
        ->set('categories', [(string) $internship->id])
        ->set('languages', ['en'])
        ->call('applyFilters')
        ->assertSee(e(route('feed', ['categories' => [(string) $internship->id], 'languages' => ['en']])), false);
});
