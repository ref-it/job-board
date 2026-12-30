<?php

namespace App\Support;

use Laravel\Socialite\Facades\Socialite;
use RuntimeException;
use SocialiteProviders\OpenIDConnect\Provider;

class OpenIdConnect
{
    /**
     * The OpenID Connect provider administrators log in with.
     */
    public static function provider(): Provider
    {
        $provider = Socialite::driver('openidconnect');

        if (! $provider instanceof Provider) {
            throw new RuntimeException('The "openidconnect" Socialite driver is not an OpenID Connect provider.');
        }

        return $provider;
    }

    /**
     * Whether someone with the given groups at the provider may administrate
     * the job portal: a member of one of OIDC_ADMIN_GROUPS, or anybody the
     * provider lets through if it is set to "*". Nobody if it is empty.
     *
     * @param  array<mixed>  $groups
     */
    public static function isAdmin(array $groups): bool
    {
        $adminGroups = config('services.openidconnect.admin_groups', []);

        if (in_array('*', $adminGroups, true)) {
            return true;
        }

        return array_intersect($adminGroups, array_filter($groups, is_string(...))) !== [];
    }
}
