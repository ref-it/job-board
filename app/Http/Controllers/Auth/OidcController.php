<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\OidcSession;
use App\Support\OpenIdConnect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

/**
 * Login and logout of administrators through OpenID Connect. Organisations
 * log in with their local accounts instead, see AuthenticatedSessionController.
 */
class OidcController extends Controller
{
    /**
     * Send the visitor to the provider to log in.
     */
    public function redirect(): SymfonyRedirectResponse
    {
        if (Auth::guard('admin')->check()) {
            return to_route('admin');
        }

        return OpenIdConnect::provider()->redirect();
    }

    /**
     * Log in the administrator the provider sends back.
     */
    public function callback(Request $request): RedirectResponse
    {
        $oidcUser = OpenIdConnect::provider()->user();
        $claims = $oidcUser->getRaw();
        $groups = is_array($claims['groups'] ?? null) ? array_values($claims['groups']) : [];

        if (! OpenIdConnect::isAdmin($groups)) {
            Log::notice('Refused administrator login: not a member of OIDC_ADMIN_GROUPS', ['sub' => $oidcUser->getId()]);

            abort(403, __('messages.not_an_admin'));
        }

        // The "sub" claim is the stable identifier of the person at the provider
        $admin = Admin::updateOrCreate(
            ['sub' => $oidcUser->getId()],
            [
                'name' => $oidcUser->getName() ?? $oidcUser->getNickname() ?? $oidcUser->getId(),
                'email' => $oidcUser->getEmail(),
                'groups' => $groups,
            ],
        );

        Auth::guard('admin')->login($admin);
        $request->session()->regenerate();

        // The id_token belongs to this login: it is sent back as
        // id_token_hint when this session logs out at the provider
        $request->session()->put('oidc_id_token', $oidcUser->accessTokenResponseBody['id_token'] ?? null);

        // Remember which session at the provider this login belongs to, so
        // the provider can end it through a back-channel logout
        $request->session()->forget('oidc_sid');
        if (is_string($claims['sid'] ?? null) && $claims['sid'] !== '') {
            // checked with every request, see LogOutEndedAdmins
            $request->session()->put('oidc_sid', $claims['sid']);
            OidcSession::updateOrCreate(
                ['sid' => $claims['sid']],
                ['session_id' => $request->session()->getId(), 'admin_id' => $admin->id],
            );
        }

        return redirect()->intended(route('admin'));
    }

    /**
     * Log the administrator out here and at the provider - otherwise the
     * next login would silently reuse the session at the provider.
     */
    public function logout(Request $request): SymfonyRedirectResponse
    {
        $idToken = $request->session()->get('oidc_id_token');
        $idToken = is_string($idToken) ? $idToken : null;

        // the id of the session may have changed since the login
        OidcSession::where('session_id', $request->session()->getId())
            ->orWhere('sid', $request->session()->get('oidc_sid'))
            ->delete();
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        try {
            return OpenIdConnect::provider()->logout($idToken, route('start'));
        } catch (Throwable $e) {
            Log::warning('Could not log out at the OpenID Connect provider', ['error' => $e->getMessage()]);

            return to_route('start');
        }
    }
}
