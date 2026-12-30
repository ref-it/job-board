<?php

namespace App\Livewire;

use App\Livewire\Concerns\WithCaptcha;
use App\Models\Category;
use App\Models\Course;
use App\Models\NewsletterSubscription;
use App\Notifications\NewsletterConfirmation;
use App\Notifications\NewsletterSettingsLink;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Subscribing to the newsletter: new offers in the chosen categories, degree
 * programmes and languages, daily or weekly. Confirmed by email (double opt-in); an
 * address already subscribed gets the link to its settings instead.
 */
class Newsletter extends Component
{
    use WithCaptcha;

    public string $email = '';

    public string $frequency = NewsletterSubscription::WEEKLY;

    /** @var array<int, string> */
    public array $categories = [];

    /** @var array<int, string> */
    public array $courses = [];

    /**
     * Languages of the offers, empty for all - at first the one of the page
     *
     * @var array<int, string>
     */
    public array $languages = [];

    /**
     * After the email was sent - the same for new and known addresses
     */
    public bool $requested = false;

    public function mount(): void
    {
        // the address from the newsletter box on the start page
        $email = request()->query('email');
        if (is_string($email)) {
            $this->email = mb_substr(trim($email), 0, 255);
        }

        $this->languages = [app()->getLocale()];

        $this->initCaptcha();
    }

    public function subscribe(): void
    {
        $this->validate([
            'email' => ['required', 'email', 'max:255'],
            'frequency' => ['required', Rule::in(NewsletterSubscription::FREQUENCIES)],
            'categories' => ['array'],
            'categories.*' => ['integer', Rule::exists('categories', 'id')],
            'courses' => ['array'],
            'courses.*' => ['integer', Rule::exists('courses', 'id')],
            'languages' => ['array'],
            'languages.*' => ['string', Rule::in(array_keys(config('app.locales')))],
        ], [], [
            'email' => __('messages.email_address'),
        ]);

        // every request sends an email to the given address
        $key = 'newsletter:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => __('messages.newsletter_too_many', ['minutes' => ceil(RateLimiter::availableIn($key) / 60)]),
            ]);
        }

        $this->validateCaptcha();
        RateLimiter::hit($key, 3600);

        $email = mb_strtolower(trim($this->email));
        $subscription = NewsletterSubscription::firstWhere('email', $email);

        if ($subscription?->isConfirmed()) {
            Notification::route('mail', $email)->notify((new NewsletterSettingsLink($subscription))->locale($subscription->locale));
        } else {
            // new, or not yet confirmed: the latest choice counts
            $subscription ??= new NewsletterSubscription(['email' => $email]);
            $subscription->fill([
                'locale' => app()->getLocale(),
                'frequency' => $this->frequency,
                'categories' => array_values(array_map(intval(...), $this->categories)),
                'courses' => array_values(array_map(intval(...), $this->courses)),
                'languages' => array_values($this->languages),
            ])->save();

            Notification::route('mail', $email)->notify((new NewsletterConfirmation($subscription))->locale($subscription->locale));
        }

        $this->requested = true;
    }

    public function render(): View
    {
        return view('livewire.newsletter', [
            'categoryOptions' => Category::listed(),
            'courseOptions' => Course::listed(),
            'languageOptions' => config('app.locales'),
        ])->title(__('messages.newsletter'));
    }
}
