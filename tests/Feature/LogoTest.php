<?php

use App\Livewire\Profile\Logo;
use App\Models\JobOffer;
use App\Models\Organization;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    Storage::fake();
    $this->organization = Organization::factory()->create();
    $this->actingAs($this->organization);
});

/**
 * @return array{int, int, string}
 */
function storedLogo(Organization $organization): array
{
    $organization->refresh();
    expect($organization->logo)->not->toBeNull();
    Storage::assertExists((string) $organization->logo);

    $info = getimagesizefromstring((string) Storage::get((string) $organization->logo));
    if ($info === false) {
        throw new RuntimeException('The stored logo is no image.');
    }

    return [$info[0], $info[1], $info['mime']];
}

test('the logo is cropped to a square and stored as webp', function (): void {
    Livewire::test(Logo::class)
        ->set('upload', UploadedFile::fake()->image('logo.png', 800, 600))
        ->call('saveLogo', 100, 0, 600)
        ->assertHasNoErrors();

    expect(storedLogo($this->organization))->toBe([400, 400, 'image/webp']);
});

test('a selection beyond the edges of the image is kept inside', function (): void {
    Livewire::test(Logo::class)
        ->set('upload', UploadedFile::fake()->image('logo.jpg', 500, 300))
        ->call('saveLogo', 450, -20, 900)
        ->assertHasNoErrors();

    expect(storedLogo($this->organization))->toBe([400, 400, 'image/webp']);
});

test('only images are accepted', function (string $name, int $kilobytes): void {
    Livewire::test(Logo::class)
        ->set('upload', UploadedFile::fake()->create($name, $kilobytes))
        ->assertHasErrors('upload');

    expect($this->organization->refresh()->logo)->toBeNull();
})->with([
    'pdf' => ['logo.pdf', 10],
    'svg' => ['logo.svg', 10],
    'too large' => ['logo.png', 6000],
]);

test('images with too many pixels are refused, however small the file is', function (): void {
    // only the header of a PNG: its size is read without decoding it
    $header = "\x89PNG\r\n\x1a\n".pack('N', 13).'IHDR'.pack('NNC5', 15000, 15000, 8, 2, 0, 0, 0);
    $header .= pack('N', crc32(substr($header, 12)));

    Livewire::test(Logo::class)
        ->set('upload', UploadedFile::fake()->createWithContent('logo.png', $header))
        ->assertHasErrors(['upload' => 'dimensions'])
        ->call('saveLogo', 0, 0, 400)
        ->assertHasErrors(['upload' => 'dimensions']);

    expect($this->organization->refresh()->logo)->toBeNull();
});

test('a new logo replaces the previous one', function (): void {
    Livewire::test(Logo::class)->set('upload', UploadedFile::fake()->image('a.png', 300, 300))->call('saveLogo', 0, 0, 300);
    $first = $this->organization->refresh()->logo;

    Livewire::test(Logo::class)->set('upload', UploadedFile::fake()->image('b.png', 300, 300))->call('saveLogo', 0, 0, 300);

    expect($this->organization->refresh()->logo)->not->toBe($first);
    Storage::assertMissing((string) $first);
});

test('the logo can be removed', function (): void {
    Livewire::test(Logo::class)->set('upload', UploadedFile::fake()->image('a.png', 300, 300))->call('saveLogo', 0, 0, 300);
    $file = (string) $this->organization->refresh()->logo;

    Livewire::test(Logo::class)->call('deleteLogo');

    expect($this->organization->refresh()->logo)->toBeNull();
    Storage::assertMissing($file);
});

test('deleting the account deletes the logo', function (): void {
    Livewire::test(Logo::class)->set('upload', UploadedFile::fake()->image('a.png', 300, 300))->call('saveLogo', 0, 0, 300);
    $file = (string) $this->organization->refresh()->logo;

    $this->organization->delete();

    Storage::assertMissing($file);
});

test('the logo is public and cached', function (): void {
    Livewire::test(Logo::class)->set('upload', UploadedFile::fake()->image('a.png', 300, 300))->call('saveLogo', 0, 0, 300);
    auth('web')->logout();

    $this->get((string) $this->organization->refresh()->logoUrl())
        ->assertOk()
        ->assertHeader('Content-Type', 'image/webp')
        ->assertHeader('Cache-Control', 'immutable, max-age=31536000, public');
});

test('organisations without logo have none', function (): void {
    $this->get(route('organizations.logo', $this->organization))->assertNotFound();
});

test('the logo is shown at the job offers of the organisation', function (): void {
    Livewire::test(Logo::class)->set('upload', UploadedFile::fake()->image('a.png', 300, 300))->call('saveLogo', 0, 0, 300);
    $jobOffer = JobOffer::factory()->for($this->organization)->approved()->create();
    $url = (string) $this->organization->refresh()->logoUrl();

    $this->get('/')->assertSee($url, false);
    $this->get(route('jobs.show', $jobOffer))->assertSee($url, false);
});

test('the profile page offers the logo upload', function (): void {
    $this->withSession(['language' => 'de'])
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Ihr Logo erscheint an allen Job-Angeboten Ihrer Organisation.');
});
