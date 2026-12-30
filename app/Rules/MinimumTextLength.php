<?php

namespace App\Rules;

use App\Support\RichText;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A minimum length of the visible text of editor HTML - markup does not count.
 */
class MinimumTextLength implements ValidationRule
{
    public function __construct(private readonly int $length) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (mb_strlen(RichText::text(is_string($value) ? $value : '')) < $this->length) {
            $fail('validation.min.string')->translate(['min' => (string) $this->length]);
        }
    }
}
