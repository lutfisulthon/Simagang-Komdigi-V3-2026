<?php

namespace App\Http\Middleware;

use App\Models\Persetujuan;
use App\Models\User;
use Closure;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class Authenticate extends Middleware
{
    public const PESAN_NONAKTIF = 'Kantor atau akun mitra ini dinonaktifkan. Hubungi admin SIMAGANG.';

    public const PESAN_PERSETUJUAN_MOBILE = 'Buka SIMAGANG lewat browser, masuk, lalu setujui penggunaan data dan NDA. Setelah itu masuk lagi di aplikasi ini.';

    /**
     * Selain wajib login, akun dari kantor yang dinonaktifkan dikeluarkan (sesi web maupun token mobile), dan akun yang
     * belum menyetujui penggunaan data dan NDA hanya bisa membuka halaman persetujuan.
     */
    public function handle($request, Closure $next, ...$guards)
    {
        $this->authenticate($request, $guards);

        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        if (! $user->kantorDinonaktifkan()) {
            return $this->butuhPersetujuan($request, $user) ? $this->mintaPersetujuan($request) : $next($request);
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

    private function butuhPersetujuan(Request $request, User $user): bool
    {
        return ! $request->routeIs('persetujuan.*', 'logout') && ! $request->is('api/logout') && Persetujuan::kurang($user);
    }

    private function mintaPersetujuan(Request $request)
    {
        // Aplikasi mobile belum punya halaman persetujuan: 401 mengembalikannya ke login, yang menjelaskan langkahnya.
        if ($request->is('api/*')) {
            return response()->json(['success' => false, 'message' => self::PESAN_PERSETUJUAN_MOBILE], 401);
        }

        return $request->expectsJson()
            ? response()->json(['success' => false, 'message' => Persetujuan::PESAN], 403)
            : redirect()->route('persetujuan.show');
    }

    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        return $request->expectsJson() ? null : route('login');
    }
}
