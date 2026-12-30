<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/**
 * The links of the newsletter emails that need no page of their own
 */
class NewsletterController extends Controller
{
    /**
     * The link of the confirmation email (double opt-in), then the settings
     */
    public function confirm(string $newsletterToken): RedirectResponse
    {
        $subscription = NewsletterSubscription::where('token', $newsletterToken)->firstOrFail();
        $subscription->confirm();

        return to_route('newsletter.settings', $newsletterToken)->with('status', __('messages.newsletter_confirmed'));
    }

    /**
     * Unsubscribing with one click from the mail program (List-Unsubscribe-Post,
     * RFC 8058) - without CSRF token, the token in the URL is the key.
     */
    public function unsubscribe(string $newsletterToken): Response
    {
        NewsletterSubscription::where('token', $newsletterToken)->delete();

        return response()->noContent();
    }
}
