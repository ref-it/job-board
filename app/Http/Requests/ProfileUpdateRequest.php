<?php

namespace App\Http\Requests;

use App\Rules\UnusedAccountEmail;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                new UnusedAccountEmail(except: $this->user('web')?->id),
            ],
            // whoever has the address can reset the password: not changed
            // with an open session alone
            'email_password' => $this->input('email') === $this->user('web')?->email
                ? ['exclude']
                : ['required', 'string', 'current_password:web'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['email_password' => __('account.current_password')];
    }
}
