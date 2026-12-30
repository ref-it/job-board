<?php

use App\Livewire\Admin\Organizations;
use App\Models\Admin;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Notifications\InactiveAccountNotice;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\PendingCommand;
use Livewire\Livewire;

beforeEach(function (): void {
    Notification::fake();
    config(['accounts.inactive_after_days' => 365, 'accounts.deletion_grace_days' => 30]);
});

function pruneInactive(): void
{
    /** @var PendingCommand $command */
    $command = test()->artisan('accounts:prune-inactive');
    $command->assertSuccessful()->run();
}

test('organisations without a login for long are asked, and deleted without a login in time', function (): void {
    $inactive = Organization::factory()->create(['name' => 'ACME']);
    $inactive->forceFill(['last_login_at' => now()->subDays(400)])->save();
    JobOffer::factory()->for($inactive)->create();
    $neverUsed = Organization::factory()->create(['created_at' => now()->subDays(400)]);
    $active = Organization::factory()->create();
    $active->forceFill(['last_login_at' => now()->subDays(10)])->save();
    $new = Organization::factory()->create();
    $blocked = Organization::factory()->create(['created_at' => now()->subDays(400)]);
    $blocked->block(Admin::factory()->create());

    pruneInactive();

    Notification::assertSentTo([$inactive, $neverUsed], InactiveAccountNotice::class);
    Notification::assertNotSentTo([$active, $new, $blocked], InactiveAccountNotice::class);
    expect($inactive->refresh()->delete_after?->toDateString())->toBe(today()->addDays(30)->toDateString());

    // asked once only
    pruneInactive();
    Notification::assertSentToTimes($inactive, InactiveAccountNotice::class, 1);

    $this->travel(31)->days();
    pruneInactive();

    expect(Organization::find($inactive->id))->toBeNull()
        ->and(JobOffer::where('organization_id', $inactive->id)->exists())->toBeFalse()
        ->and(Organization::find($neverUsed->id))->toBeNull()
        ->and(Organization::find($active->id))->not->toBeNull()
        ->and(Organization::find($blocked->id))->not->toBeNull();
});

test('logging in keeps the account', function (): void {
    $organization = Organization::factory()->create(['email' => 'jobs@acme.example', 'created_at' => now()->subDays(400)]);

    pruneInactive();
    expect($organization->refresh()->delete_after)->not->toBeNull();

    $this->post('/login', ['email' => 'jobs@acme.example', 'password' => 'password']);
    expect($organization->refresh())
        ->delete_after->toBeNull()
        ->last_login_at->not->toBeNull();

    $this->travel(31)->days();
    pruneInactive();
    expect(Organization::find($organization->id))->not->toBeNull();
});

test('the email tells until when to log in', function (): void {
    $organization = Organization::factory()->create(['name' => 'ACME', 'created_at' => now()->subDays(400)]);

    pruneInactive();

    Notification::assertSentTo($organization, InactiveAccountNotice::class, function (InactiveAccountNotice $notice) use ($organization): bool {
        app()->setLocale('de');
        $mail = $notice->toMail($organization);

        return str_contains((string) $mail->subject, 'Benötigen Sie Ihr Konto')
            && str_contains(implode(' ', $mail->introLines), today()->addDays(30)->isoFormat('L'))
            && $mail->actionUrl === route('login');
    });
});

test('a dry run changes nothing, and without a period nothing is checked', function (): void {
    $organization = Organization::factory()->create(['created_at' => now()->subDays(400)]);

    /** @var PendingCommand $command */
    $command = $this->artisan('accounts:prune-inactive', ['--dry-run' => true]);
    $command->assertSuccessful()->run();
    expect($organization->refresh()->delete_after)->toBeNull();

    config(['accounts.inactive_after_days' => null]);
    pruneInactive();
    expect($organization->refresh()->delete_after)->toBeNull();
    Notification::assertNothingSent();
});

test('the check runs daily', function (): void {
    $events = collect(resolve(Schedule::class)->events());

    expect($events->contains(fn ($event): bool => str_contains((string) $event->command, 'accounts:prune-inactive')))->toBeTrue();
});

test('administrators can exclude an account from deletion, which also calls off a pending one', function (): void {
    app()->setLocale('de');
    $organization = Organization::factory()->create(['name' => 'ACME', 'created_at' => now()->subDays(400)]);

    pruneInactive();
    expect($organization->refresh()->delete_after)->not->toBeNull();

    $this->actingAs(Admin::factory()->create(), 'admin');
    Livewire::test(Organizations::class)
        ->assertSee('Löschung vorgemerkt zum')
        ->call('toggleKeep', $organization->id)
        ->assertSee('Von automatischer Löschung ausgenommen');

    expect($organization->refresh())
        ->keep_account->toBeTrue()
        ->delete_after->toBeNull();

    $this->travel(400)->days();
    pruneInactive();
    expect(Organization::find($organization->id))->not->toBeNull();
    Notification::assertSentToTimes($organization, InactiveAccountNotice::class, 1);

    // allowed again: asked again
    Livewire::test(Organizations::class)->call('toggleKeep', $organization->id);
    pruneInactive();
    Notification::assertSentToTimes($organization, InactiveAccountNotice::class, 2);
});
