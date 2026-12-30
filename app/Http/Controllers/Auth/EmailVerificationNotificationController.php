<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(#[CurrentUser('web')] Organization $organization): RedirectResponse
    {
        if ($organization->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        $organization->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }
}
