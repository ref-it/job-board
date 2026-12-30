<?php

namespace App\Rules;

use App\Support\Captcha;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The solution of a challenge by the ALTCHA widget. Uses the solution up.
 */
class SolvedCaptcha implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Captcha::verify($value)) {
            $fail(__('messages.captcha_invalid'));
        }
    }
}
