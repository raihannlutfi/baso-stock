<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthService
{
    private const GENERIC_FAILURE = 'Username atau password salah.';
    private const MAX_REQUESTS_PER_MINUTE = 10;

    public function login(Request $request, string $username, string $password): User
    {
        $throttleKey = mb_strtolower($username).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_REQUESTS_PER_MINUTE)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages(['username' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik."]);
        }

        $user = User::where('username', $username)->first();

        if (! $user) {
            RateLimiter::hit($throttleKey);
            ActivityLogger::record('login_failed', "Login gagal untuk username tidak dikenal: {$username}.", null, null, null, null);
            throw ValidationException::withMessages(['username' => self::GENERIC_FAILURE]);
        }

        if ($user->isLocked()) {
            throw ValidationException::withMessages([
                'username' => 'Akun terkunci sampai '.$user->locked_until->timezone(config('app.timezone'))->format('H:i').' WIB. Hubungi atasan untuk membuka kunci.',
            ]);
        }

        if (! Hash::check($password, $user->password)) {
            RateLimiter::hit($throttleKey);
            $this->registerFailure($user);
            throw ValidationException::withMessages(['username' => self::GENERIC_FAILURE]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages(['username' => 'Akun dinonaktifkan. Hubungi atasan.']);
        }

        RateLimiter::clear($throttleKey);
        $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => null, 'last_login_at' => now()])->save();

        Auth::login($user);
        $request->session()->regenerate();

        ActivityLogger::record('login', "{$user->name} masuk.", $user, null, $user->branch_id, $user);

        return $user;
    }

    public function logout(Request $request): void
    {
        $user = Auth::user();

        if ($user) {
            ActivityLogger::record('logout', "{$user->name} keluar.", $user, null, $user->branch_id, $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    private function registerFailure(User $user): void
    {
        $attempts = $user->failed_login_attempts + 1;
        $limit = config('stock.max_login_attempts');

        ActivityLogger::record('login_failed', "Login gagal untuk {$user->username} (percobaan {$attempts}).", $user, null, $user->branch_id, $user);

        if ($attempts >= $limit) {
            // Counter di-reset saat dikunci agar setelah kunci berakhir pengguna mendapat percobaan penuh lagi.
            $user->forceFill([
                'failed_login_attempts' => 0,
                'locked_until' => now()->addMinutes(config('stock.lock_minutes')),
            ])->save();

            ActivityLogger::record('account.locked', "Akun {$user->username} terkunci otomatis.", $user, null, $user->branch_id, $user);

            return;
        }

        $user->forceFill(['failed_login_attempts' => $attempts])->save();
    }
}
