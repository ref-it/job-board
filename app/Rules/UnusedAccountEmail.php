<?php

namespace App\Rules;

use App\Models\Organization;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * No account uses the email address yet. The answer tells which addresses have
 * an account, so only a few of them are given away per hour and IP address.
 */
class UnusedAccountEmail implements ValidationRule
{
    public const int MAX_PER_HOUR = 20;

    /**
     * @param  string  $message  key of the message for an address in use
     * @param  int|null  $except  id of the organisation that may keep its address
     */
    public function __construct(private readonly string $message = 'validation.unique', private readonly ?int $except = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $key = 'account-email:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_HOUR)) {
            $fail('messages.account_check_too_many')->translate(['minutes' => (string) ceil(RateLimiter::availableIn($key) / 60)]);

            return;
        }

        $used = Organization::where('email', Str::lower(trim($value)))
            ->when($this->except !== null, fn ($query) => $query->whereKeyNot($this->except))
            ->exists();

        if ($used) {
            RateLimiter::hit($key, 3600);
            $fail($this->message)->translate();
        }
    }
}
