<?php

namespace App\Livewire\Jobs;

use App\Livewire\Concerns\StripsLinkPrefixes;
use App\Livewire\Concerns\WithCaptcha;
use App\Livewire\Forms\CompanyForm;
use App\Livewire\Forms\JobOfferForm;
use App\Models\Category;
use App\Models\Course;
use App\Models\JobOffer;
use App\Models\Organization;
use App\Notifications\AccountCreated;
use App\Notifications\JobOfferReceived;
use App\Notifications\JobOfferSubmitted;
use App\Rules\UnusedAccountEmail;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Submitting a job offer. Organisations without an account get one for the
 * contact email address, along with an email to set its password.
 */
class SubmitOffer extends Component
{
    use StripsLinkPrefixes;
    use WithCaptcha;

    public JobOfferForm $form;

    /**
     * Only asked without an account - organisations keep it in their profile
     */
    public CompanyForm $company;

    /**
     * The address of the account created along the way, may differ from the
     * contact address of the offer
     */
    public string $accountEmail = '';

    /**
     * Submissions per hour: of an organisation, or without an account from an IP address
     */
    public const int MAX_PER_HOUR = 10;

    public function mount(): void
    {
        if ($this->needsVerification()) {
            // back here after the link in the email
            redirect()->setIntendedUrl(route('jobs.submit'));
            $this->redirectRoute('verification.notice');

            return;
        }

        // visible for a month by default
        $this->form->published_from = today()->format('Y-m-d');
        $this->form->published_until = today()->addMonth()->format('Y-m-d');
        $this->form->language = app()->getLocale();

        $this->initCaptcha();
    }

    public function save(): void
    {
        if ($this->needsVerification()) {
            $this->redirectRoute('verification.notice');

            return;
        }

        $organization = auth('web')->user();

        // all mistakes at once, from the account down to the offer
        $checks = [fn () => $this->form->validate()];
        if (! $organization) {
            array_unshift(
                $checks,
                $this->validateAccountEmail(...),
                fn () => $this->company->validate(),
            );
        }

        $errors = [];
        foreach ($checks as $check) {
            try {
                $check();
            } catch (ValidationException $e) {
                $errors += $e->errors();
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        // every submission sends emails
        $key = 'submit-offer:'.($organization ? 'organization:'.$organization->id : 'ip:'.request()->ip());
        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_HOUR)) {
            throw ValidationException::withMessages([
                'form.title' => __('messages.submit_too_many', ['minutes' => ceil(RateLimiter::availableIn($key) / 60)]),
            ]);
        }

        $this->validateCaptcha();
        RateLimiter::hit($key, 3600);

        if ($organization) {
            $jobOffer = $this->form->store($organization);
            $organization->notify(new JobOfferReceived($jobOffer));
            $this->announce($jobOffer);

            session()->flash('status', __('messages.job_offer_submitted'));

            $this->redirectRoute('jobs.mine', navigate: true);

            return;
        }

        [$organization, $jobOffer] = DB::transaction(function (): array {
            $organization = Organization::create([
                ...$this->company->organizationAttributes(),
                'email' => Str::lower(trim($this->accountEmail)),
                // replaced through the link in the email
                'password' => Str::password(32),
            ]);

            return [$organization, $this->form->store($organization)];
        });

        // one email: thanks for the offer and the password for the new account
        $organization->notify(new AccountCreated(Password::broker()->createToken($organization), $jobOffer));
        $this->announce($jobOffer);

        session()->flash('status', __('messages.job_offer_submitted_with_account', ['email' => $organization->email]));

        $this->redirectRoute('start', navigate: true);
    }

    /**
     * Tell the job portal representatives about the new offer - in German,
     * whatever language it was submitted in.
     */
    private function announce(JobOffer $jobOffer): void
    {
        $address = config('jobs.notification_email');

        if (is_string($address) && $address !== '') {
            Notification::route('mail', $address)->notify(new JobOfferSubmitted($jobOffer)->locale('de'));
        }
    }

    /**
     * Emails about the offer only go to addresses known to belong to the account.
     */
    private function needsVerification(): bool
    {
        return auth('web')->user()?->hasVerifiedEmail() === false;
    }

    /**
     * Only submissions without an account are checked for spam.
     */
    protected function needsCaptcha(): bool
    {
        return ! auth('web')->check() && ! config('captcha.disable');
    }

    /**
     * Checked as soon as the field is left, not only when submitting
     */
    public function updatedAccountEmail(): void
    {
        $this->validateAccountEmail();
    }

    /**
     * An existing account is not taken over by someone who only knows its
     * email address: its owner has to log in.
     */
    private function validateAccountEmail(): void
    {
        $this->validate([
            'accountEmail' => ['required', 'email', 'max:255', new UnusedAccountEmail('messages.account_exists')],
        ], [], ['accountEmail' => __('messages.account_email')]);
    }

    public function render(): View
    {
        return view('livewire.jobs.submit-offer', [
            'categories' => Category::all()->sortBy(fn (Category $category): string => $category->translatedTitle()),
            'courses' => Course::all()->sortBy(fn (Course $course): string => $course->translatedTitle()),
            'needsCaptcha' => $this->needsCaptcha(),
        ])->title(__('messages.submit_job'));
    }
}
