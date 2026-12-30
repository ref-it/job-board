<?php

use App\Livewire\Jobs\SubmitOffer;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Notifications\AccountCreated;
use App\Notifications\JobOfferApproved;
use App\Notifications\JobOfferReceived;
use App\Notifications\JobOfferSubmitted;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function (): void {
    Notification::fake();
    config(['jobs.notification_email' => 'jobboerse@example.org']);
});

test('the job portal representatives are told about a new offer, in german', function (): void {
    $this->actingAs(Organization::factory()->create());
    app()->setLocale('en');

    fillJobOffer(Livewire::test(SubmitOffer::class))->call('save')->assertHasNoErrors();
    $jobOffer = JobOffer::sole();

    Notification::assertSentOnDemand(JobOfferSubmitted::class, function (JobOfferSubmitted $notification, array $channels, AnonymousNotifiable $notifiable) use ($jobOffer): bool {
        $mail = $notification->toMail($notifiable);

        return $notifiable->routes['mail'] === 'jobboerse@example.org'
            && $notification->locale === 'de'
            && $notification->jobOffer->is($jobOffer)
            && $mail->actionUrl === route('admin.jobs');
    });
});

test('nothing is announced while no address is configured', function (): void {
    config(['jobs.notification_email' => null]);
    $this->actingAs(Organization::factory()->create());

    fillJobOffer(Livewire::test(SubmitOffer::class))->call('save');

    Notification::assertSentOnDemandTimes(JobOfferSubmitted::class, 0);
});

test('organisations get thanked with a link to the status of their offer', function (): void {
    $organization = Organization::factory()->create();
    $this->actingAs($organization);
    app()->setLocale('de');

    fillJobOffer(Livewire::test(SubmitOffer::class))->call('save');
    $jobOffer = JobOffer::sole();

    Notification::assertSentTo($organization, JobOfferReceived::class, function (JobOfferReceived $notification) use ($organization, $jobOffer): bool {
        $mail = $notification->toMail($organization);

        return $mail->actionUrl === route('jobs.edit', $jobOffer)
            && $mail->introLines[0] === 'Vielen Dank für das Einreichen des Job-Angebots! Vor der Veröffentlichung wird dieses noch durch unsere Jobbörsenbeauftragten gesichtet.';
    });
});

test('without an account, one email thanks and sets the password', function (): void {
    app()->setLocale('de');

    fillJobOffer(Livewire::test(SubmitOffer::class), ['accountEmail' => 'new@example.org'])->call('save');
    $organization = Organization::sole();
    $jobOffer = JobOffer::sole();

    Notification::assertNotSentTo($organization, JobOfferReceived::class);
    Notification::assertSentTo($organization, AccountCreated::class, function (AccountCreated $notification) use ($organization, $jobOffer): bool {
        $mail = $notification->toMail($organization);
        if (! $mail instanceof MailMessage) {
            return false;
        }

        $text = implode(' ', [...$mail->introLines, ...$mail->outroLines]);

        return str_contains($text, 'Vielen Dank für das Einreichen des Job-Angebots!')
            && str_contains($text, route('jobs.edit', $jobOffer))
            && str_contains((string) $mail->actionUrl, '/reset-password/');
    });
    Notification::assertSentOnDemandTimes(JobOfferSubmitted::class, 1);
});

test('the status page shows where the offer stands', function (): void {
    $organization = Organization::factory()->create();
    $jobOffer = JobOffer::factory()->for($organization)->create();

    $this->actingAs($organization)
        ->withSession(['language' => 'de'])
        ->get(route('jobs.edit', $jobOffer))
        ->assertOk()
        ->assertSee('Wartet auf Freigabe')
        ->assertSee($jobOffer->published_until->isoFormat('L'));
});

test('text of the offer brings no links or images into the email', function (): void {
    $organization = Organization::factory()->create(['name' => '[Company](https://evil.example/company)']);
    $jobOffer = JobOffer::factory()
        ->for($organization)
        ->create([
            'title' => '[Log in](https://evil.example/login) ![x](https://evil.example/x.png)',
            'contact_person' => '[Person](https://evil.example/person)',
        ]);

    foreach ([new JobOfferSubmitted($jobOffer), new JobOfferApproved($jobOffer)] as $notification) {
        $html = (string) $notification->toMail($organization)->render();

        expect($html)->toContain('[Log in](https://evil.example/login)')
            ->not->toContain('href="https://evil.example')
            ->not->toContain('src="https://evil.example');
    }
});
