<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Course;
use App\Models\NewsletterSubscription;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The settings of a subscription, reached through the link in its emails:
 * what and how often, the language of the emails - and unsubscribing, which
 * deletes the address. With ?unsubscribe the page asks for that right away.
 */
class NewsletterSettings extends Component
{
    #[Locked]
    public string $token = '';

    public string $frequency = NewsletterSubscription::WEEKLY;

    public string $locale = 'de';

    /** @var array<int, string> */
    public array $categories = [];

    /** @var array<int, string> */
    public array $courses = [];

    /** @var array<int, string> */
    public array $languages = [];

    /**
     * Whether the page opened to unsubscribe (the link at the bottom of the emails)
     */
    #[Locked]
    public bool $unsubscribing = false;

    #[Locked]
    public bool $unsubscribed = false;

    public function mount(string $newsletterToken): void
    {
        $this->token = $newsletterToken;
        $subscription = $this->subscription();

        $this->frequency = $subscription->frequency;
        $this->locale = $subscription->locale;
        $this->categories = array_map(strval(...), $subscription->categories ?? []);
        $this->courses = array_map(strval(...), $subscription->courses ?? []);
        $this->languages = $subscription->languages ?? [];
        $this->unsubscribing = request()->routeIs('newsletter.unsubscribe');
    }

    private function subscription(): NewsletterSubscription
    {
        return NewsletterSubscription::where('token', $this->token)->firstOrFail();
    }

    public function save(): void
    {
        $this->validate([
            'frequency' => ['required', Rule::in(NewsletterSubscription::FREQUENCIES)],
            'locale' => ['required', Rule::in(array_keys(config('app.locales')))],
            'categories' => ['array'],
            'categories.*' => ['integer', Rule::exists('categories', 'id')],
            'courses' => ['array'],
            'courses.*' => ['integer', Rule::exists('courses', 'id')],
            'languages' => ['array'],
            'languages.*' => ['string', Rule::in(array_keys(config('app.locales')))],
        ]);

        $subscription = $this->subscription();
        $subscription->update([
            'frequency' => $this->frequency,
            'locale' => $this->locale,
            'categories' => array_values(array_map(intval(...), $this->categories)),
            'courses' => array_values(array_map(intval(...), $this->courses)),
            'languages' => array_values($this->languages),
        ]);
        // whoever opens the link has the email: confirmed after all, if not yet
        $subscription->confirm();

        Flux::toast(variant: 'success', text: __('messages.newsletter_saved'));
    }

    public function unsubscribe(): void
    {
        $this->subscription()->delete();
        $this->unsubscribed = true;
    }

    public function render(): View
    {
        return view('livewire.newsletter-settings', [
            'subscription' => $this->unsubscribed ? null : $this->subscription(),
            'categoryOptions' => Category::listed(),
            'courseOptions' => Course::listed(),
            'languageOptions' => config('app.locales'),
        ])->title(__('messages.newsletter_settings'));
    }
}
