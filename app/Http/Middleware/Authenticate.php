<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class Authenticate extends Middleware
{
    public const PESAN_NONAKTIF = 'Kantor atau akun mitra ini dinonaktifkan. Hubungi admin SIMAGANG.';

    /** Selain wajib login, akun dari kantor yang dinonaktifkan dikeluarkan (sesi web maupun token mobile). */
    public function handle($request, Closure $next, ...$guards)
    {
        $this->authenticate($request, $guards);

        $user = $request->user();

        if (! $user instanceof User || ! $user->kantorDinonaktifkan()) {
            return $next($request);
        }

        // 401 membuat aplikasi mobile kembali ke halaman login.
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['success' => false, 'message' => self::PESAN_NONAKTIF], 401);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => self::PESAN_NONAKTIF]);
    }

    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        return $request->expectsJson() ? null : route('login');
    }
}
