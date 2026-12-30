<?php

namespace App\Listeners;

use App\Models\Organization;
use Illuminate\Auth\Events\Login;

/**
 * Remembers when an organisation logged in last - which also keeps an account
 * asked about its inactivity, see the command accounts:prune-inactive.
 */
class RecordOrganizationLogin
{
    public function handle(Login $event): void
    {
        if (! $event->user instanceof Organization) {
            return;
        }

        $event->user->forceFill([
            'last_login_at' => now(),
            'deletion_notified_at' => null,
            'delete_after' => null,
        ])->saveQuietly();
    }
}
