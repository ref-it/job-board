<?php

namespace App\Livewire\Concerns;

use Illuminate\Validation\ValidationException;
use Mews\Captcha\Facades\Captcha;

/**
 * An image captcha for forms anybody can send. Every answer can be checked
 * only once, so a wrong one is followed by a new image.
 */
trait WithCaptcha
{
    public string $captcha = '';

    /**
     * Kept fixed between requests: every new image replaces the expected answer.
     */
    public string $captchaSrc = '';

    protected function needsCaptcha(): bool
    {
        return ! config('captcha.disable');
    }

    protected function initCaptcha(): void
    {
        if ($this->needsCaptcha()) {
            $this->captchaSrc = Captcha::src('default');
        }
    }

    /**
     * A new image, for when the current one cannot be read
     */
    public function refreshCaptcha(): void
    {
        $this->captcha = '';
        $this->resetValidation('captcha');
        $this->initCaptcha();
    }

    /**
     * @throws ValidationException if the answer is missing or wrong
     */
    protected function validateCaptcha(): void
    {
        if (! $this->needsCaptcha()) {
            return;
        }

        try {
            $this->validate(
                ['captcha' => ['required', 'captcha']],
                ['captcha.captcha' => __('messages.captcha_invalid')],
                ['captcha' => __('messages.spam_protection')],
            );
        } catch (ValidationException $e) {
            // an answer can only be checked once - ask a new question
            $this->captcha = '';
            $this->captchaSrc = Captcha::src('default');

            throw $e;
        }
    }
}
