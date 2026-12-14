<?php

namespace App\Support;

use App\Models\UserProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Records login attempts and password changes for the Profile page.
 * Writes ONLY to the new tables DartaChalaniLoginAudit and DartaChalaniUserProfile.
 * Never throws: a logging problem must not stop anyone from logging in.
 */
class LoginActivity
{
    public const SUCCESS = 'SUCCESS';

    public const FAILED = 'FAILED';

    public const PASSWORD_CHANGE_REQUIRED = 'PASSWORD_CHANGE_REQUIRED';

    public const PASSWORD_CHANGED = 'PASSWORD_CHANGED';

    public const PASSWORD_CHANGE_FAILED = 'PASSWORD_CHANGE_FAILED';

    // Session keys: values as they were just BEFORE this login reset them (shown on the profile page).
    public const SESSION_PREVIOUS_LOGIN = 'profile.previous_login';

    public const SESSION_FAILED_BEFORE = 'profile.failed_before_login';

    public const SESSION_LAST_FAILED_BEFORE = 'profile.last_failed_before_login';

    /** Database server time (Nepal time, same as GETDATE() used by the existing tables); the app itself runs on UTC. */
    private static function dbNow()
    {
        return DB::raw('GETDATE()');
    }

    public static function record(Request $request, ?int $userId, string $username, string $status, ?string $info = null): void
    {
        try {
            DB::table('DartaChalaniLoginAudit')->insert([
                'user_id' => $userId,
                'username' => mb_substr($username, 0, 50),
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
                'login_status' => $status,
                'additional_info' => $info !== null ? mb_substr($info, 0, 255) : null,
                'attempt_time' => self::dbNow(),
            ]);

            if ($userId === null) {
                return;
            }

            UserProfile::forUser($userId);   // make sure the row exists
            $profileRow = DB::table('DartaChalaniUserProfile')->where('user_id', $userId);
            if ($status === self::SUCCESS) {
                // Remember the previous login and earlier failures before they are reset.
                $before = (clone $profileRow)->first(['last_login', 'failed_login_attempts', 'last_failed_login']);
                if ($request->hasSession()) {
                    $request->session()->put([
                        self::SESSION_PREVIOUS_LOGIN => $before->last_login ?? null,
                        self::SESSION_FAILED_BEFORE => (int) ($before->failed_login_attempts ?? 0),
                        self::SESSION_LAST_FAILED_BEFORE => $before->last_failed_login ?? null,
                    ]);
                }
                $profileRow->update(['last_login' => self::dbNow(), 'failed_login_attempts' => 0, 'last_failed_login' => null, 'updated_at' => self::dbNow()]);
            } elseif ($status === self::FAILED) {
                $profileRow->update([
                    'failed_login_attempts' => DB::raw('failed_login_attempts + 1'),
                    'last_failed_login' => self::dbNow(),
                    'updated_at' => self::dbNow(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Login activity not recorded: '.$e->getMessage());
        }
    }

    public static function passwordChanged(int $userId): void
    {
        try {
            UserProfile::forUser($userId);   // make sure the row exists
            DB::table('DartaChalaniUserProfile')->where('user_id', $userId)
                ->update(['password_changed_at' => self::dbNow(), 'updated_at' => self::dbNow()]);
        } catch (\Throwable $e) {
            Log::warning('Password change date not recorded: '.$e->getMessage());
        }
    }
}
