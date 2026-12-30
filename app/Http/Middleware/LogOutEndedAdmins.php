<?php

namespace App\Http\Middleware;

use App\Models\OidcSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logs an administrator out whose session at the OpenID Connect provider
 * ended. The back-channel logout deletes the session here by its id, but that
 * changes when an organisation logs in in the same browser - the entry in
 * OidcSession is gone either way.
 */
class LogOutEndedAdmins
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $sid = $request->session()->get('oidc_sid');

        if (is_string($sid) && OidcSession::whereKey($sid)->doesntExist()) {
            auth('admin')->logout();
            $request->session()->forget(['oidc_sid', 'oidc_id_token']);
            $request->session()->regenerateToken();
        }

        return $next($request);
    }
}
