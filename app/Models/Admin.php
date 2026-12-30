<?php

namespace App\Models;

use Database\Factories\AdminFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * An administrator, logged in through OpenID Connect. Organisations with a
 * local account are kept apart in their own table, see Organization.
 */
#[Fillable([
    'sub',
    'name',
    'email',
    'groups',
])]
#[Hidden([
    'remember_token',
])]
class Admin extends Authenticatable
{
    /** @use HasFactory<AdminFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'groups' => 'array',
        ];
    }

    /**
     * @return HasMany<OidcSession, $this>
     */
    public function oidcSessions(): HasMany
    {
        return $this->hasMany(OidcSession::class);
    }
}
