<?php

use App\Models\JobOffer;
use App\Models\Organization;
use Illuminate\Support\Facades\Storage;

test('responses kept by proxies set no cookies', function (): void {
    Storage::fake();
    Storage::put('logos/logo.webp', 'logo');
    $organization = Organization::factory()->create();
    $organization->forceFill(['logo' => 'logos/logo.webp'])->save();

    foreach ([route('feed'), (string) $organization->logoUrl()] as $url) {
        $response = $this->get($url)->assertOk();

        expect($response->headers->get('Cache-Control'))->toContain('public')
            ->and($response->headers->getCookies())->toBe([]);
    }
});

test('the language of the feed follows its address', function (): void {
    JobOffer::factory()->approved()->create();

    $this->withSession(['language' => 'en'])->get(route('feed'))->assertSee('<language>de</language>', false);
    $this->get(route('feed', ['languages' => ['en']]))->assertSee('<language>en</language>', false);
});

test('an unknown organisation has no logo', function (): void {
    $this->get('/organizations/999/logo')->assertNotFound();
});

test('pages are not shown in frames of other sites', function (string $path): void {
    $response = $this->get($path);

    expect($response->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'self'")
        ->and($response->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
})->with(['/', '/login', '/feed', '/unknown']);
