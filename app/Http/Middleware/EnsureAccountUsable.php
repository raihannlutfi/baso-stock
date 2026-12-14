<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Menolak akun yang dinonaktifkan/terkunci di tengah sesi dan memaksa ganti password sementara. */
class EnsureAccountUsable
{
    private const ALLOWED_WHEN_PASSWORD_PENDING = ['password.edit', 'password.update', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if (! $user->is_active || $user->isLocked()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['username' => 'Akun tidak dapat digunakan. Hubungi atasan.']);
        }

        if ($user->must_change_password && ! $request->routeIs(self::ALLOWED_WHEN_PASSWORD_PENDING)) {
            return redirect()->route('password.edit');
        }

        return $next($request);
    }
}
