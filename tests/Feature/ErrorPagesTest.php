<?php

use App\Models\JobOffer;
use App\Models\Organization;

test('an unknown address shows the 404 page within the usual layout, in the language of the visitor', function (string $locale, string $heading): void {
    $this->withSession(['language' => $locale])
        ->get('/does-not-exist')
        ->assertNotFound()
        ->assertSee($heading)
        ->assertSee(route('jobs.submit'))
        ->assertSee('id="content"', false);
})->with([
    ['de', 'Seite nicht gefunden'],
    ['en', 'Page not found'],
]);

test('the sidebar of a logged in organisation stays on the 404 page', function (): void {
    $this->actingAs(Organization::factory()->create(), 'web')
        ->get('/jobs/12345')
        ->assertNotFound()
        ->assertSee(route('jobs.mine'));
});

test('an offer of another organisation shows the 403 page within the usual layout', function (): void {
    $jobOffer = JobOffer::factory()->create();

    $this->actingAs(Organization::factory()->create(), 'web')
        ->withSession(['language' => 'de'])
        ->get(route('jobs.edit', $jobOffer))
        ->assertForbidden()
        ->assertSee('Zugriff verweigert')
        ->assertSee(route('jobs.mine'));
});

test('a missing offer shows the 404 page in the language of the visitor', function (): void {
    $this->withSession(['language' => 'de'])
        ->get('/jobs/12345')
        ->assertNotFound()
        ->assertSee('Seite nicht gefunden');
});
