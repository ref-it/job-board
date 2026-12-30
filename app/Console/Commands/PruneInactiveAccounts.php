<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Notifications\InactiveAccountNotice;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Like in StuMV: organisations without a login for ACCOUNT_INACTIVE_AFTER_DAYS
 * are asked by email whether they still need their account. Without a login
 * within ACCOUNT_DELETION_GRACE_DAYS after that, the account is deleted along
 * with its job offers and logo. Logging in keeps it, see
 * App\Listeners\RecordOrganizationLogin. Blocked accounts are left alone: they
 * cannot log in to keep themselves. So are accounts administrators excluded.
 */
#[Signature('accounts:prune-inactive {--dry-run : Only tell what would happen}')]
#[Description('Asks inactive organisations whether they still need their account and deletes those that did not log in')]
class PruneInactiveAccounts extends Command
{
    public function handle(): int
    {
        $afterDays = config('accounts.inactive_after_days');
        if (! is_int($afterDays)) {
            $this->comment('ACCOUNT_INACTIVE_AFTER_DAYS is not set, nothing to do.');

            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');
        if ($dryRun) {
            $this->comment('Dry run: no emails are sent and nothing is deleted.');
        }

        $deleted = $this->deleteExpired($dryRun);
        $asked = $this->askInactive(now()->subDays($afterDays), $dryRun);

        $this->info("{$asked} account(s) asked, {$deleted} account(s) deleted.");

        return self::SUCCESS;
    }

    private function deleteExpired(bool $dryRun): int
    {
        $organizations = Organization::query()
            ->whereNull('blocked_at')
            ->where('keep_account', false)
            ->whereNotNull('delete_after')
            ->where('delete_after', '<', now())
            ->get();

        foreach ($organizations as $organization) {
            $this->line("  x {$organization->name} <{$organization->email}>: no login since being asked on {$organization->deletion_notified_at?->toDateString()}, deleting");
            if (! $dryRun) {
                // the job offers go with the account (cascade), the logo too
                $organization->delete();
            }
        }

        return $organizations->count();
    }

    private function askInactive(\DateTimeInterface $cutoff, bool $dryRun): int
    {
        $organizations = Organization::query()
            ->whereNull('blocked_at')
            ->where('keep_account', false)
            ->whereNull('deletion_notified_at')
            // the last login, or the creation for accounts never used
            ->where(fn (Builder $query) => $query
                ->where('last_login_at', '<', $cutoff)
                ->orWhere(fn (Builder $query) => $query->whereNull('last_login_at')->where('created_at', '<', $cutoff)))
            ->get();

        $deleteAfter = today()->addDays((int) config('accounts.deletion_grace_days'))->endOfDay();

        foreach ($organizations as $organization) {
            $since = ($organization->last_login_at ?? $organization->created_at)?->toDateString();
            $this->line("  + {$organization->name} <{$organization->email}>: inactive since {$since}, asking");
            if ($dryRun) {
                continue;
            }

            $organization->forceFill(['deletion_notified_at' => now(), 'delete_after' => $deleteAfter])->saveQuietly();
            // organisations are addressed in German, as on the job portal by default
            $organization->notify(new InactiveAccountNotice($deleteAfter)->locale('de'));
        }

        return $organizations->count();
    }
}
