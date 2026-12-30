<?php

use App\Livewire\Admin\Legal;
use App\Livewire\Admin\StartInfo;
use App\Models\Admin;
use App\Models\Organization;
use App\Models\PageText;
use Livewire\Livewire;

test('the pages show their texts', function (string $key, string $url): void {
    // the migration creates the entries, even without text files
    expect(PageText::where('key', $key)->exists())->toBeTrue();

    setPageText($key, '<p>Eigener Seitentext</p>');

    $this->withSession(['language' => 'de'])->get($url)->assertOk()->assertSee('Eigener Seitentext');
})->with([
    'start' => ['start', '/'],
    'imprint' => ['imprint', '/imprint'],
    'privacy' => ['privacy', '/privacy'],
    'accessibility' => ['accessibility', '/accessibility'],
]);

test('the pages work without texts', function (string $url): void {
    PageText::query()->update(['de' => null, 'en' => null]);

    $this->withSession(['language' => 'de'])->get($url)->assertOk()->assertDontSee('Hinweise');
})->with(['/', '/imprint', '/privacy', '/accessibility']);

test('administrators edit the start text, cleaned before it is stored', function (): void {
    setPageText('start', '<p>Herzlich willkommen</p>');
    $admin = Admin::factory()->create();
    $this->actingAs($admin, 'admin');

    Livewire::test(StartInfo::class)
        ->assertSet('texts.start.de', fn (string $html): bool => str_contains($html, 'Herzlich willkommen'))
        ->set('texts.start.de', '<h2>Neue Einleitung</h2><p onclick="steal()">Hallo<script>alert(1)</script></p>')
        ->set('texts.start.en', '<p>New introduction</p>')
        ->call('save')
        ->assertHasNoErrors();

    $text = PageText::firstWhere('key', 'start');
    expect($text?->de)->toBe('<h2>Neue Einleitung</h2><p>Hallo</p>')
        ->and($text?->updated_by)->toBe($admin->id);

    auth('admin')->logout();
    $this->withSession(['language' => 'de'])->get('/')->assertSee('Neue Einleitung')->assertDontSee('Herzlich willkommen');
    $this->withSession(['language' => 'en'])->get('/')->assertSee('New introduction');
});

test('without an english text the german one is shown', function (): void {
    $this->actingAs(Admin::factory()->create(), 'admin');

    Livewire::test(Legal::class)
        ->set('texts.imprint.de', '<p>Deutsches Impressum</p>')
        ->set('texts.imprint.en', '<p></p>')
        ->call('save');

    expect(PageText::firstWhere('key', 'imprint')?->en)->toBeNull();

    auth('admin')->logout();
    $this->withSession(['language' => 'en'])->get('/imprint')->assertSee('Deutsches Impressum');
});

test('the legal texts are edited together', function (): void {
    $this->actingAs(Admin::factory()->create(), 'admin');

    Livewire::test(Legal::class)
        ->assertSet('texts', fn (array $texts): bool => array_keys($texts) === ['imprint', 'privacy', 'accessibility'])
        ->set('texts.privacy.de', '<p>Neue Datenschutzerklärung</p>')
        ->call('save');

    auth('admin')->logout();
    $this->withSession(['language' => 'de'])->get('/privacy')->assertSee('Neue Datenschutzerklärung');
});

test('the editors are shown to administrators only', function (string $url): void {
    $this->get($url)->assertRedirect(route('admin.login'));
    $this->actingAs(Organization::factory()->create())->get($url)->assertRedirect(route('admin.login'));
    $this->actingAs(Admin::factory()->create(), 'admin')->get($url)->assertOk()->assertSee('data-flux-editor', false);
})->with(['/admin/info/start', '/admin/info/legal']);

test('the further offers on the start page are optional and edited with the notes', function (): void {
    setPageText('start', '<p>Herzlich willkommen</p>');
    $this->withSession(['language' => 'de'])->get('/')->assertSee('Hinweise')->assertDontSee('Weitere Angebote');

    $this->actingAs(Admin::factory()->create(), 'admin');
    Livewire::test(StartInfo::class)
        ->assertSet('texts', fn (array $texts): bool => array_keys($texts) === ['start', 'start_more'])
        ->set('texts.start_more.de', '<p>Auch das Studierendenwerk sucht Hilfskräfte.</p>')
        ->call('save')
        ->assertHasNoErrors();

    auth('admin')->logout();
    $this->withSession(['language' => 'de'])->get('/')
        ->assertSeeInOrder(['Hinweise', 'Herzlich willkommen', 'Weitere Angebote', 'Auch das Studierendenwerk sucht Hilfskräfte.']);

    $this->actingAs(Admin::query()->firstOrFail(), 'admin');
    Livewire::test(StartInfo::class)->set('texts.start_more.de', '<p></p>')->call('save');

    auth('admin')->logout();
    $this->withSession(['language' => 'de'])->get('/')->assertDontSee('Weitere Angebote');
});
