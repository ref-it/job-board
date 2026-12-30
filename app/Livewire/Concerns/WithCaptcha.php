<?php

namespace App\Livewire\Concerns;

use App\Rules\SolvedCaptcha;
use App\Support\Captcha;
use Illuminate\Validation\ValidationException;

/**
 * Spam protection for forms anybody can send, see App\Support\Captcha. Every
 * solution counts only once, so a refused one is followed by a new challenge.
 */
trait WithCaptcha
{
    /**
     * The solution, set by the widget when the form is sent
     */
    public string $captcha = '';

    protected function needsCaptcha(): bool
    {
        return Captcha::enabled();
    }

    /**
     * @throws ValidationException if the solution is missing or refused
     */
    protected function validateCaptcha(): void
    {
        if (! $this->needsCaptcha()) {
            return;
        }

        try {
            $this->validate(
                ['captcha' => ['required', new SolvedCaptcha]],
                ['captcha.required' => __('messages.captcha_invalid')],
            );
        } catch (ValidationException $e) {
            $this->captcha = '';
            $this->dispatch('captcha-reset');

            throw $e;
        }
    }
}
