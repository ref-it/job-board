<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Links a Laravel session to the session at the OpenID Connect provider it
 * was created for, so a back-channel logout can end it.
 */
#[Fillable([
    'sid',
    'session_id',
    'admin_id',
])]
#[WithoutIncrementing]
class OidcSession extends Model
{
    protected $primaryKey = 'sid';

    protected $keyType = 'string';

    /**
     * @return BelongsTo<Admin, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
