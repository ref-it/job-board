<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends the session of an organisation as soon as an administrator blocked it.
 * Only the organisation is logged out: an administrator logged in in the same
 * browser stays.
 */
class LogOutBlockedOrganizations
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $organization = $request->user('web');

        if ($organization instanceof Organization && $organization->isBlocked()) {
            auth('web')->logout();
            $request->session()->regenerateToken();
            // kept until a page shows it, see partials/account-blocked
            $request->session()->put('account_blocked', true);
        }

        return $next($request);
    }
}
