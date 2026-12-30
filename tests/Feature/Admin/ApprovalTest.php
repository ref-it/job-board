<?php

use App\Livewire\Admin\JobsAdministration;
use App\Livewire\Admin\PendingJobOffersItem;
use App\Models\Admin;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Notifications\CompanyProfileChanged;
use App\Notifications\JobOfferApproved;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function (): void {
    Notification::fake();
    $this->admin = Admin::factory()->create(['name' => 'Ada Admin']);
    $this->actingAs($this->admin, 'admin');
});

test('the job offers waiting for approval are listed first', function (): void {
    JobOffer::factory()->create(['title' => 'Waiting offer']);
    JobOffer::factory()->approved()->create(['title' => 'Published offer']);

    Livewire::test(JobsAdministration::class)
        ->assertSee('Waiting offer')
        ->assertDontSee('Published offer')
        ->set('status', 'published')
        ->assertSee('Published offer')
        ->assertDontSee('Waiting offer')
        ->set('status', 'all')
        ->assertSee('Published offer')
        ->assertSee('Waiting offer');
});

test('the offers can be filtered by every status', function (string $status): void {
    $offers = [
        'pending' => JobOffer::factory()->create(),
        'published' => JobOffer::factory()->approved()->create(),
        'scheduled' => JobOffer::factory()->approved()->create(['published_from' => today()->addWeek(), 'published_until' => today()->addMonth()]),
        'expired' => JobOffer::factory()->approved()->create(['published_from' => today()->subMonth(), 'published_until' => today()->subDay()]),
    ];

    $listed = Livewire::test(JobsAdministration::class)->set('status', $status)->viewData('jobOffers')->pluck('id')->all();

    expect($listed)->toBe([$offers[$status]->id])
        ->and($offers[$status]->status())->toBe($status);
})->with(['pending', 'published', 'scheduled', 'expired']);

test('approving publishes the offer and tells the organisation', function (): void {
    $jobOffer = JobOffer::factory()->create();

    Livewire::test(JobsAdministration::class)->call('approve', $jobOffer->id, $jobOffer->refresh()->reviewVersion());

    $jobOffer->refresh();
    expect($jobOffer->status())->toBe(JobOffer::STATUS_PUBLISHED)
        ->and($jobOffer->approved_by)->toBe($this->admin->id)
        ->and($jobOffer->approved_at?->isToday())->toBeTrue();
    Notification::assertSentTo($jobOffer->organization, JobOfferApproved::class);

    auth('admin')->logout();
    $this->get('/')->assertSee($jobOffer->title);
});

test('the approval can be revoked', function (): void {
    $jobOffer = JobOffer::factory()->approved()->create();

    Livewire::test(JobsAdministration::class)->call('revokeApproval', $jobOffer->id);

    expect($jobOffer->refresh()->status())->toBe(JobOffer::STATUS_PENDING);
    auth('admin')->logout();
    $this->get('/')->assertDontSee($jobOffer->title);
});

test('offers can be featured', function (): void {
    $jobOffer = JobOffer::factory()->approved()->create();

    Livewire::test(JobsAdministration::class)->call('toggleFeatured', $jobOffer->id);
    expect($jobOffer->refresh()->featured)->toBeTrue();

    Livewire::test(JobsAdministration::class)->call('toggleFeatured', $jobOffer->id);
    expect($jobOffer->refresh()->featured)->toBeFalse();
});

test('offers can be deleted after confirming', function (): void {
    $jobOffer = JobOffer::factory()->create();

    Livewire::test(JobsAdministration::class)
        ->call('confirmDelete', $jobOffer->id)
        ->call('delete');

    expect(JobOffer::count())->toBe(0);
});

test('the sidebar shows how many offers are waiting', function (): void {
    JobOffer::factory()->count(3)->create();

    $this->withSession(['language' => 'de'])->get('/admin/jobs')->assertSee('3 warten auf Freigabe');
});

test('the mail tells the organisation when the offer is visible', function (): void {
    $organization = Organization::factory()->create();
    $jobOffer = JobOffer::factory()->for($organization)->approved()->create(['published_until' => today()->addMonth()]);
    app()->setLocale('de');

    $mail = new JobOfferApproved($jobOffer)->toMail($organization);

    expect($mail->subject)->toBe('Freigegeben: '.$jobOffer->title)
        ->and($mail->actionUrl)->toBe(route('jobs.show', $jobOffer))
        ->and(implode(' ', $mail->introLines))->toContain(today()->addMonth()->isoFormat('L'));
});

test('the sidebar count follows the approvals', function (): void {
    $jobOffer = JobOffer::factory()->create();

    Livewire::test(PendingJobOffersItem::class)->assertViewHas('pending', 1);

    Livewire::test(JobsAdministration::class)
        ->call('approve', $jobOffer->id, $jobOffer->refresh()->reviewVersion())
        ->assertDispatched('job-offers-changed');

    Livewire::test(PendingJobOffersItem::class)->assertViewHas('pending', 0);
});

test('an offer changed since it was listed is not approved', function (string $changed): void {
    $organization = Organization::factory()->create();
    $jobOffer = JobOffer::factory()->for($organization)->create();
    $version = $jobOffer->refresh()->reviewVersion();

    $changed === 'offer'
        ? $jobOffer->update(['title' => 'Something else'])
        : $organization->update(['description' => '<p>Something else</p>']);

    Livewire::test(JobsAdministration::class)->call('approve', $jobOffer->id, $version);

    expect($jobOffer->refresh()->approved)->toBeFalse();
    Notification::assertNothingSent();
})->with(['offer', 'company']);

test('the list approves the version it shows', function (): void {
    $jobOffer = JobOffer::factory()->create();

    Livewire::test(JobsAdministration::class)
        ->assertSeeHtml("approve({$jobOffer->id}, '{$jobOffer->refresh()->reviewVersion()}')");
});

test('the representatives are told when the company data at approved offers changes', function (): void {
    config(['jobs.notification_email' => 'jobboerse@example.org']);
    $organization = Organization::factory()->create();
    $jobOffer = JobOffer::factory()->for($organization)->create();

    // nothing public yet
    $organization->update(['website' => 'one.example']);
    Notification::assertSentOnDemandTimes(CompanyProfileChanged::class, 0);

    $jobOffer->approve($this->admin);
    $organization->update(['website' => 'two.example']);
    // not shown to visitors
    $organization->update(['email' => 'new@example.org']);

    Notification::assertSentOnDemandTimes(CompanyProfileChanged::class, 1);
    Notification::assertSentOnDemand(CompanyProfileChanged::class, fn (CompanyProfileChanged $notification): bool => $notification->fields === ['website']
        && $notification->toMail($organization)->actionUrl === route('jobs.show', $jobOffer));
});
