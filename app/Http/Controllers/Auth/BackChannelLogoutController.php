<?php

namespace App\Http\Controllers\Auth;

use App\Models\Admin;
use App\Models\OidcSession;
use App\Support\OpenIdConnect;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Session;
use InvalidArgumentException;
use UnexpectedValueException;

/**
 * OpenID Connect Back-Channel Logout: the provider tells us that a session
 * there ended, so the administrator's session here ends as well.
 * https://openid.net/specs/openid-connect-backchannel-1_0.html
 */
class BackChannelLogoutController
{
    public function __invoke(Request $request): Response
    {
        $token = $request->input('logout_token');
        if (! is_string($token) || $token === '') {
            return $this->response(400);
        }

        try {
            $claims = OpenIdConnect::provider()->verifyLogoutToken($token);
        } catch (InvalidArgumentException|UnexpectedValueException|DomainException) {
            // A token that is malformed, forged, expired or replayed
            return $this->response(400);
        }

        $sessions = OidcSession::query();
        if (is_string($claims['sid'] ?? null) && $claims['sid'] !== '') {
            // One session at the provider ended: end the session it was used for
            $sessions->where('sid', $claims['sid']);
        } else {
            // No session given: the administrator logged out everywhere
            $sessions->whereIn('admin_id', Admin::where('sub', $claims['sub'] ?? null)->select('id'));
        }

        $handler = Session::getHandler();
        foreach ($sessions->get() as $session) {
            $handler->destroy($session->session_id);
            $session->delete();
        }

        return $this->response(200);
    }

    private function response(int $status): Response
    {
        // The specification asks for responses that are never cached
        return response('', $status)->header('Cache-Control', 'no-store');
    }
}
