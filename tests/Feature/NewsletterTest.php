<?php

use App\Livewire\Admin\NewsletterSubscribers;
use App\Livewire\Newsletter;
use App\Livewire\NewsletterSettings;
use App\Models\Admin;
use App\Models\Category;
use App\Models\Course;
use App\Models\JobOffer;
use App\Models\NewsletterSubscription;
use App\Notifications\NewsletterConfirmation;
use App\Notifications\NewsletterDigest;
use App\Notifications\NewsletterSettingsLink;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\PendingCommand;
use Livewire\Livewire;
use PHPUnit\Framework\ExpectationFailedException;
use Symfony\Component\Mime\Email;

beforeEach(function (): void {
    RateLimiter::clear('newsletter:127.0.0.1');
    Notification::fake();
});

/**
 * An offer visible since the given day
 *
 * @param  array<string, mixed>  $attributes
 */
function offerPublished(string $title, string $day, array $attributes = []): JobOffer
{
    return JobOffer::factory()->create([
        'title' => $title,
        'approved' => true,
        'approved_at' => $day,
        'published_from' => $day,
        'published_until' => today()->addMonth(),
        ...$attributes,
    ]);
}

function sentTo(string $email, string $notification): bool
{
    try {
        Notification::assertSentOnDemand($notification, fn (object $sent, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === $email);

        return true;
    } catch (ExpectationFailedException) {
        return false;
    }
}

function sendNewsletter(): void
{
    /** @var PendingCommand $command */
    $command = test()->artisan('newsletter:send');
    $command->assertSuccessful()->run();
}

test('the newsletter is linked on the start page, in its box and in the footer', function (): void {
    $this->withSession(['language' => 'de'])
        ->get('/')
        ->assertSee('href="'.route('newsletter').'"', false)
        ->assertSee('E-Mail-Newsletter');

    $this->withSession(['language' => 'en'])->get('/newsletter')->assertOk()->assertSee(__('messages.newsletter_subscribe', locale: 'en'));
});

test('the address from the box on the start page is filled in', function (): void {
    Livewire::withQueryParams(['email' => '  student@example.org '])
        ->test(Newsletter::class)
        ->assertSet('email', 'student@example.org')
        ->assertSet('requested', false);

    Livewire::withQueryParams(['email' => ['not', 'a', 'string']])
        ->test(Newsletter::class)
        ->assertSet('email', '');
});

test('subscribing stores the choice unconfirmed and asks to confirm it', function (): void {
    $internship = Category::create(['title' => ['de' => 'Praktikum']]);
    $informatics = Course::create(['title' => ['de' => 'Informatik']]);

    Livewire::test(Newsletter::class)
        ->set('email', 'Student@Example.org')
        ->set('frequency', NewsletterSubscription::DAILY)
        ->set('categories', [(string) $internship->id])
        ->set('courses', [(string) $informatics->id])
        ->call('subscribe')
        ->assertHasNoErrors()
        ->assertSet('requested', true);

    $subscription = NewsletterSubscription::where('email', 'student@example.org')->firstOrFail();
    expect($subscription->isConfirmed())->toBeFalse()
        ->and($subscription->frequency)->toBe(NewsletterSubscription::DAILY)
        ->and($subscription->categories)->toBe([$internship->id])
        ->and($subscription->courses)->toBe([$informatics->id])
        ->and($subscription->token)->toHaveLength(64);

    expect(sentTo('student@example.org', NewsletterConfirmation::class))->toBeTrue();
    $mail = new NewsletterConfirmation($subscription)->toMail(new AnonymousNotifiable);
    expect($mail->actionUrl)->toBe(route('newsletter.confirm', $subscription->token));
});

test('an address subscribed already only gets the link to its settings', function (): void {
    $subscription = NewsletterSubscription::factory()->confirmed()->create(['email' => 'student@example.org', 'frequency' => NewsletterSubscription::WEEKLY]);

    Livewire::test(Newsletter::class)
        ->set('email', 'student@example.org')
        ->set('frequency', NewsletterSubscription::DAILY)
        ->call('subscribe')
        ->assertSet('requested', true);

    expect($subscription->refresh()->frequency)->toBe(NewsletterSubscription::WEEKLY)
        ->and(sentTo('student@example.org', NewsletterSettingsLink::class))->toBeTrue()
        ->and(sentTo('student@example.org', NewsletterConfirmation::class))->toBeFalse();
});

test('an unconfirmed address takes the latest choice and is asked again', function (): void {
    $subscription = NewsletterSubscription::factory()->create(['email' => 'student@example.org', 'frequency' => NewsletterSubscription::WEEKLY]);

    Livewire::test(Newsletter::class)->set('email', 'student@example.org')->set('frequency', NewsletterSubscription::DAILY)->call('subscribe');

    expect($subscription->refresh()->frequency)->toBe(NewsletterSubscription::DAILY)
        ->and(sentTo('student@example.org', NewsletterConfirmation::class))->toBeTrue();
});

test('the link of the confirmation email confirms and leads to the settings', function (): void {
    $subscription = NewsletterSubscription::factory()->create();

    $this->withSession(['language' => 'de'])
        ->get(route('newsletter.confirm', $subscription->token))
        ->assertRedirect(route('newsletter.settings', $subscription->token));

    expect($subscription->refresh()->isConfirmed())->toBeTrue()
        ->and($subscription->refresh()->sent_until?->isToday())->toBeTrue();

    $this->get('/newsletter/confirm/'.str_repeat('a', 64))->assertNotFound();
    $this->get('/newsletter/'.str_repeat('a', 64))->assertNotFound();
});

test('the settings can be changed later', function (): void {
    $subscription = NewsletterSubscription::factory()->confirmed()->create(['email' => 'student@example.org']);
    $thesis = Category::create(['title' => ['de' => 'Abschlussarbeit']]);

    $this->withSession(['language' => 'de'])
        ->get(route('newsletter.settings', $subscription->token))
        ->assertOk()
        ->assertSee('student@example.org');

    Livewire::test(NewsletterSettings::class, ['newsletterToken' => $subscription->token])
        ->set('frequency', NewsletterSubscription::WEEKLY)
        ->set('locale', 'en')
        ->set('categories', [(string) $thesis->id])
        ->call('save')
        ->assertHasNoErrors();

    $subscription->refresh();
    expect($subscription->frequency)->toBe(NewsletterSubscription::WEEKLY)
        ->and($subscription->locale)->toBe('en')
        ->and($subscription->categories)->toBe([$thesis->id]);
});

test('the unsubscribe link asks first, then deletes the address', function (): void {
    $subscription = NewsletterSubscription::factory()->confirmed()->create();

    $this->withSession(['language' => 'de'])
        ->get(route('newsletter.unsubscribe', $subscription->token))
        ->assertOk()
        ->assertSee('Möchtest du dich vom Newsletter abmelden?');
    expect($subscription->fresh())->not->toBeNull();

    $this->get(route('newsletter.unsubscribe', $subscription->token));
    Livewire::withUrlParams([])->test(NewsletterSettings::class, ['newsletterToken' => $subscription->token])
        ->call('unsubscribe')
        ->assertSet('unsubscribed', true);

    expect($subscription->fresh())->toBeNull();
});

test('mail programs unsubscribe with one click', function (): void {
    $subscription = NewsletterSubscription::factory()->confirmed()->create();

    $this->post(route('newsletter.unsubscribe.one-click', $subscription->token), ['List-Unsubscribe' => 'One-Click'])
        ->assertNoContent();

    expect($subscription->fresh())->toBeNull();
});

test('the newsletter brings the matching offers published since the last one', function (): void {
    $internship = Category::create(['title' => ['de' => 'Praktikum']]);
    $minijob = Category::create(['title' => ['de' => 'Minijob']]);
    $subscription = NewsletterSubscription::factory()->confirmed(today()->subDays(3)->toDateString())->create([
        'email' => 'student@example.org',
        'categories' => [$internship->id],
    ]);

    offerPublished('Praktikum gestern', today()->subDay()->toDateString(), ['categories' => [$internship->id]]);
    offerPublished('Praktikum vor drei Tagen', today()->subDays(3)->toDateString(), ['categories' => [$internship->id]]);
    offerPublished('Praktikum heute', today()->toDateString(), ['categories' => [$internship->id]]);
    offerPublished('Praktikum vor einer Woche', today()->subWeek()->toDateString(), ['categories' => [$internship->id]]);
    offerPublished('Minijob gestern', today()->subDay()->toDateString(), ['categories' => [$minijob->id]]);
    JobOffer::factory()->create(['title' => 'Nicht freigegeben', 'categories' => [$internship->id], 'published_from' => today()->subDay()]);

    sendNewsletter();

    Notification::assertSentOnDemand(NewsletterDigest::class, function (NewsletterDigest $digest, array $channels, AnonymousNotifiable $notifiable): bool {
        expect($notifiable->routes['mail'])->toBe('student@example.org')
            ->and($digest->jobOffers->pluck('title')->sort()->values()->all())->toBe(['Praktikum gestern', 'Praktikum vor drei Tagen']);

        $mail = $digest->toMail($notifiable);
        $text = implode("\n", $mail->introLines).implode("\n", $mail->outroLines);
        expect($text)->toContain(route('newsletter.unsubscribe', $digest->subscription->token))
            ->toContain(route('newsletter.settings', $digest->subscription->token))
            ->toContain(route('jobs.show', $digest->jobOffers->first()));

        return true;
    });
    expect($subscription->refresh()->sent_until?->isToday())->toBeTrue();

    // the next day: only what was new today
    $this->travel(1)->days();
    Notification::fake();
    sendNewsletter();
    Notification::assertSentOnDemand(NewsletterDigest::class, fn (NewsletterDigest $digest): bool => $digest->jobOffers->pluck('title')->all() === ['Praktikum heute']);
});

test('the newsletter mail can be unsubscribed from in the mail program', function (): void {
    $subscription = NewsletterSubscription::factory()->confirmed()->create();
    $jobOffer = offerPublished('Werkstudium', today()->subDay()->toDateString());

    $message = new NewsletterDigest($subscription, collect([$jobOffer]))->toMail(new AnonymousNotifiable);
    $email = new Email;
    foreach ($message->callbacks as $callback) {
        $callback($email);
    }

    expect($email->getHeaders()->get('List-Unsubscribe')?->getBodyAsString())->toBe('<'.route('newsletter.unsubscribe', $subscription->token).'>')
        ->and($email->getHeaders()->get('List-Unsubscribe-Post')?->getBodyAsString())->toBe('List-Unsubscribe=One-Click');
});

test('without new offers there is no newsletter, weekly ones come a week after the last', function (): void {
    $daily = NewsletterSubscription::factory()->confirmed(today()->subDay()->toDateString())->create();
    $weekly = NewsletterSubscription::factory()->weekly()->confirmed(today()->subDays(3)->toDateString())->create();
    $unconfirmed = NewsletterSubscription::factory()->create();

    sendNewsletter();
    Notification::assertNothingSent();
    expect($daily->refresh()->sent_until?->isToday())->toBeTrue()
        ->and($weekly->refresh()->sent_until?->isSameDay(today()->subDays(3)))->toBeTrue();

    // published after that run: the daily one gets it with the next, the weekly one when due
    offerPublished('Neues Angebot', today()->addDay()->toDateString());
    $this->travel(4)->days();
    sendNewsletter();

    Notification::assertSentOnDemandTimes(NewsletterDigest::class, 2);
    expect($unconfirmed->fresh())->not->toBeNull();
});

test('unconfirmed addresses are deleted after a week', function (): void {
    $old = NewsletterSubscription::factory()->create(['created_at' => now()->subDays(8)]);
    $recent = NewsletterSubscription::factory()->create(['created_at' => now()->subDays(2)]);
    $confirmed = NewsletterSubscription::factory()->confirmed()->create(['created_at' => now()->subYear()]);

    sendNewsletter();

    expect($old->fresh())->toBeNull()
        ->and($recent->fresh())->not->toBeNull()
        ->and($confirmed->fresh())->not->toBeNull();
});

test('the email address is validated', function (): void {
    Livewire::test(Newsletter::class)->set('email', 'no address')->call('subscribe')->assertHasErrors('email');
    Livewire::test(Newsletter::class)->set('email', 'student@example.org')->set('frequency', 'hourly')->call('subscribe')->assertHasErrors('frequency');

    expect(NewsletterSubscription::count())->toBe(0);
    Notification::assertNothingSent();
});

test('a visitor cannot send confirmation emails without limit', function (): void {
    foreach (range(1, 5) as $attempt) {
        Livewire::test(Newsletter::class)->set('email', "student{$attempt}@example.org")->call('subscribe')->assertSet('requested', true);
    }

    Livewire::test(Newsletter::class)->set('email', 'student6@example.org')->call('subscribe')->assertHasErrors('email');
    expect(NewsletterSubscription::count())->toBe(5);
});

test('the captcha has to be solved', function (): void {
    config(['captcha.disable' => false]);

    $component = Livewire::test(Newsletter::class)
        ->set('email', 'student@example.org')
        ->set('captcha', 'wrong')
        ->call('subscribe')
        ->assertHasErrors('captcha')
        ->assertDispatched('captcha-reset');
    expect(NewsletterSubscription::count())->toBe(0);

    $component->set('captcha', solveCaptcha())->call('subscribe')->assertHasNoErrors();

    expect(NewsletterSubscription::count())->toBe(1);
});

test('administrators see the subscribers and can delete them', function (): void {
    $confirmed = NewsletterSubscription::factory()->confirmed()->create(['email' => 'confirmed@example.org']);
    NewsletterSubscription::factory()->create(['email' => 'pending@example.org']);

    $this->get(route('admin.newsletter'))->assertRedirect(route('admin.login'));

    $this->actingAs(Admin::factory()->create(), 'admin')
        ->withSession(['language' => 'de'])
        ->get(route('admin.newsletter'))
        ->assertOk()
        ->assertSee('confirmed@example.org')
        ->assertSee('pending@example.org');

    Livewire::test(NewsletterSubscribers::class)
        ->set('status', NewsletterSubscribers::STATUS_UNCONFIRMED)
        ->assertSee('pending@example.org')
        ->assertDontSee('confirmed@example.org')
        ->call('confirmDelete', $confirmed->id)
        ->call('delete');

    expect($confirmed->fresh())->toBeNull()
        ->and(NewsletterSubscription::count())->toBe(1);
});

test('the newsletter brings only offers in the chosen languages, at first the one of the page', function (): void {
    app()->setLocale('en');
    Livewire::test(Newsletter::class)->assertSet('languages', ['en']);

    $subscription = NewsletterSubscription::factory()->confirmed(today()->subDays(2)->toDateString())->create(['languages' => ['de']]);
    offerPublished('Deutsches Angebot', today()->subDay()->toDateString(), ['language' => 'de']);
    offerPublished('English offer', today()->subDay()->toDateString(), ['language' => 'en']);

    expect($subscription->newOffers(today())->pluck('title')->all())->toBe(['Deutsches Angebot']);

    $subscription->update(['languages' => []]);
    expect($subscription->newOffers(today())->pluck('title')->sort()->values()->all())->toBe(['Deutsches Angebot', 'English offer']);

    Livewire::test(NewsletterSettings::class, ['newsletterToken' => $subscription->token])
        ->assertSet('languages', [])
        ->set('languages', ['en'])
        ->call('save')
        ->assertHasNoErrors();
    expect($subscription->refresh()->languages)->toBe(['en']);

    Livewire::test(NewsletterSettings::class, ['newsletterToken' => $subscription->token])
        ->set('languages', ['xx'])
        ->call('save')
        ->assertHasErrors('languages.0');
});
