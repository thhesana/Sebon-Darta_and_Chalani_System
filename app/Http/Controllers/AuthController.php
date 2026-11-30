<?php

namespace App\Http\Controllers;

use App\Models\DartaChalaniUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Ported 1:1 from the legacy index.php / ChangePassword.php / logout.php.
 * Branching (active check, legacy-plaintext-forces-change, bcrypt verify)
 * is preserved exactly.
 */
class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login', ['error' => '']);
    }

    public function login(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $username = trim((string) $request->input('username'));
        $password = trim((string) $request->input('password'));
        $error = '';

        $user = DartaChalaniUser::where('username', $username)->first();

        if ($user) {
            if (! $user->isActive()) {
                $error = 'Your account is not active. Please contact admin.';
            } elseif ($user->password_hash === $password) {
                // Plain text password on file → force password change
                session([
                    'force_change_user_id' => $user->user_id,
                    'force_change_username' => $user->username,
                ]);

                return redirect()->route('password.change.show');
            } elseif (Hash::check($password, $user->password_hash)) {
                Auth::login($user);
                $request->session()->regenerate();

                return redirect()->route('dashboard');
            } else {
                $error = 'Invalid password.';
            }
        } else {
            $error = 'Username not found.';
        }

        return view('auth.login', [
            'error' => $error,
            'oldUsername' => $username,
        ]);
    }

    public function showChangePassword()
    {
        if (! session('force_change_user_id')) {
            return redirect()->route('login');
        }

        return view('auth.change_password', ['error' => null, 'passwordUpdated' => false]);
    }

    public function changePassword(Request $request)
    {
        $username = session('force_change_username');

        if (! $username) {
            return redirect()->route('login');
        }

        $oldPassword = (string) $request->input('old_password');
        $newPassword = (string) $request->input('new_password');
        $confirmPassword = (string) $request->input('confirm_password');
        $error = null;
        $passwordUpdated = false;

        // Mirrors the legacy query exactly, including the literal active = 'Y' filter.
        $row = DB::selectOne(
            "SELECT [username], [password_hash] FROM [Darta_Chalani_Centralise_System].[dbo].[DartaChalaniUsers] WHERE username = ? AND active = 'Y'",
            [$username]
        );

        if ($row) {
            if ($oldPassword === $row->password_hash) {
                if ($newPassword === $confirmPassword) {
                    $newHash = Hash::make($newPassword);

                    DB::update(
                        'UPDATE [Darta_Chalani_Centralise_System].[dbo].[DartaChalaniUsers] SET [password_hash] = ? WHERE [username] = ?',
                        [$newHash, $username]
                    );

                    $passwordUpdated = true;
                    session()->forget(['force_change_user_id', 'force_change_username']);
                } else {
                    $error = 'New password and confirmation do not match!';
                }
            } else {
                $error = 'Old password is incorrect!';
            }
        } else {
            $error = 'User not found or account not active!';
        }

        return view('auth.change_password', compact('error', 'passwordUpdated'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
