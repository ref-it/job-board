<?php

use App\Livewire\Jobs\SubmitOffer;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Notifications\AccountCreated;
use App\Rules\UnusedAccountEmail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function (): void {
    Notification::fake();
});

test('submitting without an account creates one for the account email address', function (): void {
    fillJobOffer(Livewire::test(SubmitOffer::class), ['accountEmail' => 'Jobs@Example.org'])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('start'));

    $organization = Organization::sole();
    expect($organization->name)->toBe('ACME GmbH')
        ->and($organization->email)->toBe('jobs@example.org')
        ->and($organization->hasVerifiedEmail())->toBeFalse()
        ->and(JobOffer::sole()->organization_id)->toBe($organization->id)
        ->and(JobOffer::sole()->approved)->toBeFalse();

    Notification::assertSentTo($organization, AccountCreated::class);
    $this->assertGuest('web');
});

test('the link in the email sets the password and confirms the email address', function (): void {
    fillJobOffer(Livewire::test(SubmitOffer::class))->call('save');
    $organization = Organization::sole();

    Notification::assertSentTo($organization, AccountCreated::class, function (AccountCreated $notification) use ($organization): true {
        $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $organization->email,
            'password' => 'a-new-password',
            'password_confirmation' => 'a-new-password',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

        return true;
    });

    expect($organization->refresh()->hasVerifiedEmail())->toBeTrue();
    $this->post('/login', ['email' => $organization->email, 'password' => 'a-new-password']);
    $this->assertAuthenticatedAs($organization);
});

test('an existing account is not used without logging in', function (): void {
    $existing = Organization::factory()->create(['email' => 'jobs@example.org']);

    fillJobOffer(Livewire::test(SubmitOffer::class), ['accountEmail' => 'JOBS@example.org'])
        ->call('save')
        ->assertHasErrors(['accountEmail']);

    expect(JobOffer::count())->toBe(0)
        ->and(Organization::count())->toBe(1);
    Notification::assertNothingSent();
});

test('nothing is created when the job offer is invalid', function (): void {
    fillJobOffer(Livewire::test(SubmitOffer::class), ['title' => ''])
        ->call('save')
        ->assertHasErrors(['form.title']);

    expect(Organization::count())->toBe(0);
});

test('guests have to solve the captcha, a wrong answer gets a new one', function (): void {
    config(['captcha.disable' => false]);

    $component = fillJobOffer(Livewire::test(SubmitOffer::class))
        ->assertSee('alt="Captcha"', false)
        ->set('captcha', 'wrong');
    $before = $component->get('captchaSrc');

    $component->call('save')
        ->assertHasErrors(['captcha'])
        ->assertSet('captcha', '');

    expect($component->get('captchaSrc'))->not->toBe($before)
        ->and(Organization::count())->toBe(0)
        ->and(JobOffer::count())->toBe(0);
});

test('logged in organisations submit without captcha and without a new account', function (): void {
    config(['captcha.disable' => false]);
    $organization = Organization::factory()->create();
    $this->actingAs($organization);

    fillJobOffer(Livewire::test(SubmitOffer::class))
        ->assertDontSee('alt="Captcha"', false)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('jobs.mine'));

    expect(Organization::count())->toBe(1)
        ->and(JobOffer::sole()->organization_id)->toBe($organization->id);
    Notification::assertNotSentTo($organization, AccountCreated::class);
});

test('the account email address may differ from the contact address, the company data goes to the account', function (): void {
    fillJobOffer(Livewire::test(SubmitOffer::class), [
        'accountEmail' => 'hr@acme.example',
        'contact_email' => 'jobs@acme.example',
        'company.website' => 'acme.example',
    ])->call('save')->assertHasNoErrors();

    $organization = Organization::sole();
    expect($organization->email)->toBe('hr@acme.example')
        ->and($organization->name)->toBe('ACME GmbH')
        ->and($organization->website)->toBe('acme.example')
        ->and($organization->description)->toContain('Firma')
        ->and(JobOffer::sole()->contact_email)->toBe('jobs@acme.example');
});

test('without an account the account email address is asked first, and the company', function (): void {
    $response = $this->withSession(['language' => 'de'])->get('/jobs/submit')->assertOk();

    // the account first, then the offer, then the company
    $response->assertSeeInOrder(['wire:model.live.blur="accountEmail"', 'wire:model.live.blur="form.title"', 'wire:model="company.name"'], false);

    Livewire::test(SubmitOffer::class)->call('save')->assertHasErrors(['accountEmail', 'company.name', 'company.description']);
});

test('organisations with an account are not asked for their company data again', function (): void {
    $organization = Organization::factory()->create();

    $this->actingAs($organization)
        ->get('/jobs/submit')
        ->assertOk()
        ->assertDontSee('wire:model="company.name"', false)
        ->assertDontSee('wire:model.live.blur="accountEmail"', false);

    fillJobOffer(Livewire::test(SubmitOffer::class))->call('save')->assertHasNoErrors();
    expect(Organization::count())->toBe(1);
});

test('a new captcha can be asked for', function (): void {
    config(['captcha.disable' => false]);

    $component = Livewire::test(SubmitOffer::class)->set('captcha', 'abc');
    $before = $component->get('captchaSrc');

    $component->call('refreshCaptcha')->assertSet('captcha', '');
    expect($component->get('captchaSrc'))->not->toBe($before);
});

test('pasted addresses lose the part shown in front of the input', function (): void {
    $component = fillJobOffer(Livewire::test(SubmitOffer::class))
        ->set('company.linkedin', 'https://www.linkedin.com/company/acme/')
        ->assertSet('company.linkedin', 'acme')
        ->set('form.link', 'https://acme.example/jobs/1')
        ->assertSet('form.link', 'acme.example/jobs/1');

    $component->call('save')->assertHasNoErrors();

    expect(Organization::sole()->linkedin)->toBe('acme')
        ->and(JobOffer::sole()->link)->toBe('acme.example/jobs/1');
});

test('an account email address in use is reported right away, with the other mistakes', function (): void {
    Organization::factory()->create(['email' => 'taken@example.org']);

    Livewire::test(SubmitOffer::class)
        ->set('accountEmail', 'Taken@Example.org')
        ->assertHasErrors(['accountEmail'])
        ->call('save')
        ->assertHasErrors(['accountEmail', 'company.name', 'form.title']);

    Livewire::test(SubmitOffer::class)
        ->set('accountEmail', 'free@example.org')
        ->assertHasNoErrors(['accountEmail']);
});

test('an address changed while the form is open has to be verified first', function (): void {
    $organization = Organization::factory()->create();
    $this->actingAs($organization);
    $component = fillJobOffer(Livewire::test(SubmitOffer::class));

    $organization->forceFill(['email_verified_at' => null])->save();

    $component->call('save')->assertRedirect(route('verification.notice'));
    expect(JobOffer::count())->toBe(0);
    Notification::assertNothingSent();
});

test('submissions are limited per hour', function (bool $withAccount): void {
    if ($withAccount) {
        $this->actingAs(Organization::factory()->create());
    }

    foreach (range(1, SubmitOffer::MAX_PER_HOUR) as $i) {
        fillJobOffer(Livewire::test(SubmitOffer::class), ['accountEmail' => "jobs{$i}@example.org"])->call('save')->assertHasNoErrors();
    }

    fillJobOffer(Livewire::test(SubmitOffer::class), ['accountEmail' => 'more@example.org'])->call('save')->assertHasErrors(['form.title']);
    expect(JobOffer::count())->toBe(SubmitOffer::MAX_PER_HOUR);
})->with(['with an account' => true, 'without an account' => false]);

test('only a few addresses with an account are given away per hour', function (): void {
    Organization::factory()->create(['email' => 'taken@example.org']);

    foreach (range(1, UnusedAccountEmail::MAX_PER_HOUR) as $i) {
        Livewire::test(SubmitOffer::class)->set('accountEmail', 'taken@example.org')->assertHasErrors(['accountEmail']);
    }

    $messages = array_map(
        fn (string $email): string => Livewire::test(SubmitOffer::class)->set('accountEmail', $email)->errors()->first('accountEmail'),
        ['taken@example.org', 'free@example.org'],
    );
    expect($messages[0])->toBe($messages[1])->not->toBe(__('messages.account_exists'));
});
