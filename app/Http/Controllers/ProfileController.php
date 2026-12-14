<?php

namespace App\Http\Controllers;

use App\Models\UserProfile;
use App\Support\LoginActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * "My Profile" page (Welcome : <username> in the header) — also the landing page after login.
 * Shows Account Details, Password Security and Login Audit History.
 * Profile data lives in the NEW tables DartaChalaniUserProfile and DartaChalaniLoginAudit.
 */
class ProfileController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $profile = new UserProfile(['failed_login_attempts' => 0]);
        $history = collect();
        $loadError = false;

        // This is the post-login landing page: never let a profile/audit problem block it.
        try {
            $profile = UserProfile::forUser((int) $user->user_id);
            $history = DB::table('DartaChalaniLoginAudit')
                ->where('user_id', (int) $user->user_id)
                ->orderByDesc('attempt_time')
                ->limit(12)
                ->get();
        } catch (\Throwable $e) {
            Log::warning('Profile data could not be loaded: '.$e->getMessage());
            $loadError = true;
        }

        // Snapshot taken at login (LoginActivity) before the counters were reset, so the page shows
        // the login BEFORE this one and the failed attempts that happened before it.
        $hasSnapshot = $request->session()->has(LoginActivity::SESSION_PREVIOUS_LOGIN);
        $previousLogin = $hasSnapshot ? $request->session()->get(LoginActivity::SESSION_PREVIOUS_LOGIN) : $profile->last_login;
        $failedBefore = (int) $request->session()->get(LoginActivity::SESSION_FAILED_BEFORE, 0);
        $lastFailedBefore = $request->session()->get(LoginActivity::SESSION_LAST_FAILED_BEFORE);

        return view('profile.index', [
            'user' => $user,
            'profile' => $profile,
            'history' => $history,
            'loadError' => $loadError,
            'previousLogin' => $previousLogin,
            'hasSnapshot' => $hasSnapshot,
            // failed attempts before this login + any since (e.g. someone guessing while you are logged in)
            'failedAttempts' => $failedBefore + (int) $profile->failed_login_attempts,
            'lastFailed' => $profile->last_failed_login ?? $lastFailedBefore,
        ]);
    }

    public function showChangePassword()
    {
        return view('profile.change_password');
    }

    public function changePassword(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'old_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:6', 'different:old_password'],
            'confirm_password' => ['required', 'same:new_password'],
        ], [
            'new_password.different' => 'New password must be different from the current password.',
            'confirm_password.same' => 'New password and confirmation do not match.',
        ]);

        $stored = (string) DB::table('DartaChalaniUsers')->where('user_id', $user->user_id)->value('password_hash');

        // Logged-in users always have a hashed password (plain-text ones are forced through
        // AuthController::changePassword before they can log in), so only a real hash check is accepted.
        if ($stored === '' || ! Hash::check($data['old_password'], $stored)) {
            LoginActivity::record($request, (int) $user->user_id, $user->username,
                LoginActivity::PASSWORD_CHANGE_FAILED, 'Wrong current password on Change Password');

            return back()->withErrors(['old_password' => 'Current password is incorrect.']);
        }

        $newHash = Hash::make($data['new_password']);
        DB::table('DartaChalaniUsers')->where('user_id', $user->user_id)->update(['password_hash' => $newHash]);

        // Keep THIS session logged in; auth.session logs out every other session (their stored hash no longer matches).
        $user->password_hash = $newHash;
        $request->session()->regenerate();

        LoginActivity::passwordChanged((int) $user->user_id);
        LoginActivity::record($request, (int) $user->user_id, $user->username,
            LoginActivity::PASSWORD_CHANGED, 'Password changed from profile; other sessions signed out');

        return redirect()->route('profile.index')->with('success', 'Password updated successfully. Other sessions have been signed out.');
    }
}
