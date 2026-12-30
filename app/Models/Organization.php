<?php

namespace App\Models;

use App\Notifications\CompanyProfileChanged;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Database\Factories\OrganizationFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * A local account of an organisation or company that submits and edits job
 * offers. Administrators are kept apart in their own table, see Admin.
 */
#[Fillable([
    'name',
    'email',
    'password',
    'description',
    'website',
    'linkedin',
    'xing',
    'instagram',
    'mastodon',
])]
#[Hidden([
    'password',
    'remember_token',
])]
class Organization extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory, Notifiable;

    /**
     * What visitors see of the organisation at its job offers
     */
    public const array PUBLIC_FIELDS = ['name', 'description', 'website', 'linkedin', 'xing', 'instagram', 'mastodon', 'logo'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'blocked_at' => 'datetime',
            'last_login_at' => 'datetime',
            'deletion_notified_at' => 'datetime',
            'delete_after' => 'datetime',
            'keep_account' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function blockedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'blocked_by');
    }

    /**
     * Blocked organisations cannot log in, and their offers are not shown.
     */
    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    public function block(Admin $admin): void
    {
        $this->forceFill(['blocked_at' => now(), 'blocked_by' => $admin->id])->save();
    }

    /**
     * Whether the account is never deleted for inactivity, and whether it is
     * excluded by an administrator from that
     */
    public function keep(bool $keep = true): void
    {
        $this->forceFill([
            'keep_account' => $keep,
            // a pending deletion is called off
            ...($keep ? ['deletion_notified_at' => null, 'delete_after' => null] : []),
        ])->save();
    }

    public function unblock(): void
    {
        $this->forceFill(['blocked_at' => null, 'blocked_by' => null])->save();
    }

    /**
     * @return HasMany<JobOffer, $this>
     */
    public function jobOffers(): HasMany
    {
        return $this->hasMany(JobOffer::class);
    }

    /**
     * @param  string  $token
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification);
    }

    /**
     * The URL of the logo, changing with every new upload so it can be cached for long.
     */
    public function logoUrl(): ?string
    {
        if ($this->logo === null) {
            return null;
        }

        return route('organizations.logo', ['organization' => $this, 'v' => pathinfo($this->logo, PATHINFO_FILENAME)]);
    }

    /**
     * Changes to the company data show up at approved offers right away: the
     * job portal representatives are told, to have a look at them.
     */
    private function announcePublicChanges(): void
    {
        $fields = array_values(array_filter(self::PUBLIC_FIELDS, fn (string $field): bool => $this->wasChanged($field)));
        $address = config('jobs.notification_email');

        if ($fields === [] || $this->isBlocked() || ! is_string($address) || $address === '') {
            return;
        }

        $jobOffer = $this->jobOffers()->where('approved', true)->whereDate('published_until', '>=', today())->orderBy('published_from')->first();

        if ($jobOffer !== null) {
            Notification::route('mail', $address)->notify(new CompanyProfileChanged($this, $jobOffer, $fields)->locale('de'));
        }
    }

    protected static function booted(): void
    {
        static::updated(fn (Organization $organization) => $organization->announcePublicChanges());

        // the logo goes with the account
        static::deleted(function (Organization $organization): void {
            if ($organization->logo !== null) {
                Storage::delete($organization->logo);
            }
        });
    }
}
