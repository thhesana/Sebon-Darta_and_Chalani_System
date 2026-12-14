<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Profile details for a login, stored in the NEW table [dbo].[DartaChalaniUserProfile].
 * One row per DartaChalaniUsers.user_id; created automatically when first needed.
 */
class UserProfile extends Model
{
    protected $connection = 'sqlsrv';

    protected $table = 'DartaChalaniUserProfile';

    protected $primaryKey = 'profile_id';

    // created_at comes from the DB default (GETDATE(), Nepal time); updated_at is set by LoginActivity.
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'password_changed_at',
        'last_login',
        'failed_login_attempts',
        'last_failed_login',
    ];

    protected $casts = [
        'password_changed_at' => 'datetime',
        'last_login' => 'datetime',
        'last_failed_login' => 'datetime',
        'failed_login_attempts' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public static function forUser(int $userId): self
    {
        return static::firstOrCreate(['user_id' => $userId], ['failed_login_attempts' => 0]);
    }
}
