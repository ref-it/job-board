<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Rules\UnusedAccountEmail;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Mews\Captcha\Facades\Captcha;

class RegisteredUserController extends Controller
{
    /**
     * Accounts created from an IP address per hour
     */
    public const int MAX_PER_HOUR = 5;

    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register', [
            'captchaSrc' => config('captcha.disable') ? null : Captcha::src('default'),
        ]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // every registration sends an email to the given address
        $key = 'register:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_HOUR)) {
            throw ValidationException::withMessages([
                'email' => __('messages.register_too_many', ['minutes' => ceil(RateLimiter::availableIn($key) / 60)]),
            ]);
        }

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', new UnusedAccountEmail],
            'password' => ['required', 'confirmed', Password::defaults()],
            'captcha' => config('captcha.disable') ? [] : ['required', 'captcha'],
        ], ['captcha.captcha' => __('messages.captcha_invalid')], ['captcha' => __('messages.spam_protection')]);

        RateLimiter::hit($key, 3600);

        $user = Organization::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
