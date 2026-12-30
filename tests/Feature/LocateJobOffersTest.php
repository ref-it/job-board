<?php

use App\Models\JobOffer;
use Illuminate\Testing\PendingCommand;

test('existing offers get the position of their place', function (): void {
    fakePlaces(['Ilmenau' => [50.6838, 10.9195]]);

    $first = JobOffer::factory()->create(['place' => 'Ilmenau']);
    $second = JobOffer::factory()->create(['place' => 'Ilmenau']);
    $unknown = JobOffer::factory()->create(['place' => 'Nirgendwo']);
    $located = JobOffer::factory()->create(['place' => 'Erfurt']);
    $located->forceFill(['latitude' => 50.9787, 'longitude' => 11.0328])->save();
    $remote = JobOffer::factory()->create(['place' => null]);

    /** @var PendingCommand $command */
    $command = $this->artisan('jobs:locate');
    $command->expectsOutputToContain('Located 2 of 3 job offers.')
        ->assertSuccessful()
        ->run();

    expect($first->refresh()->coordinates())->toBe([10.9195, 50.6838])
        ->and($second->refresh()->coordinates())->toBe([10.9195, 50.6838])
        ->and($unknown->refresh()->coordinates())->toBeNull()
        ->and($located->refresh()->coordinates())->toBe([11.0328, 50.9787])
        ->and($remote->refresh()->coordinates())->toBeNull();
});

test('without imported places nothing is looked up', function (): void {
    /** @var PendingCommand $command */
    $command = $this->artisan('jobs:locate');
    $command->assertFailed()->run();
});
