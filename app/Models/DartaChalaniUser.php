<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Maps to the existing [dbo].[DartaChalaniUsers] table used by the legacy
 * PHP app. Table/column names and the lack of timestamps are dictated by
 * that existing schema and must not be changed.
 */
class DartaChalaniUser extends Authenticatable
{
    protected $connection = 'sqlsrv';

    protected $table = 'DartaChalaniUsers';

    protected $primaryKey = 'user_id';

    public $timestamps = false;

    protected $fillable = [
        'username',
        'password_hash',
        'active',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected $casts = [
        'IsSuperAdmin' => 'boolean',
    ];

    public function isSuperAdmin(): bool
    {
        return (bool) $this->IsSuperAdmin;
    }

    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    /**
     * Matches the legacy check: active stored as integer 1 or string 'Y'.
     */
    public function isActive(): bool
    {
        return $this->active == 1 || strtoupper((string) $this->active) === 'Y';
    }
}
