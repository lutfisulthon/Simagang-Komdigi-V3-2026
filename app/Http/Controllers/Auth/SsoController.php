<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Login lewat Portal SSO (SatuAkses) dengan pola token handoff:
 * portal mengirim kode sekali pakai ke /sso/callback, lalu kode ditukar server-to-server ke portal.
 *
 * Simagang TIDAK membuat akun baru dari SSO, karena role intern/mentor/institusi/industri
 * membutuhkan data profil di tabel lain. Akun harus sudah ada (dicocokkan lewat email pada login pertama).
 */
class SsoController extends Controller
{
    public function callback(Request $request): RedirectResponse
    {
        $config = config('services.portal_sso');

        if (empty($config['url']) || empty($config['client_id']) || empty($config['client_secret'])) {
            return $this->gagal('Login lewat Portal SatuAkses belum diaktifkan di Simagang.');
        }

        $code = $request->query('code');
        if (! is_string($code) || $code === '' || strlen($code) > 200) {
            return $this->gagal('Tautan masuk dari Portal tidak valid. Silakan buka ulang dari Portal.');
        }

        try {
            $response = Http::acceptJson()
                ->timeout($config['timeout'])
                ->post($config['url'].'/sso/exchange', [
                    'code' => $code,
                    'clientId' => $config['client_id'],
                    'clientSecret' => $config['client_secret'],
                ]);
        } catch (Throwable $e) {
            Log::warning('[sso] Portal tidak dapat dihubungi: '.$e->getMessage());

            return $this->gagal('Portal SatuAkses tidak dapat dihubungi. Coba beberapa saat lagi.');
        }

        $portalUser = $response->successful() ? $response->json('data.user') : null;
        if (! is_array($portalUser)) {
            return $this->gagal('Tautan masuk dari Portal tidak valid atau sudah kedaluwarsa. Silakan buka ulang dari Portal.');
        }

        $portalUserId = filter_var($portalUser['id'] ?? null, FILTER_VALIDATE_INT);
        $email = strtolower(trim((string) ($portalUser['email'] ?? '')));
        if ($portalUserId === false || $email === '') {
            return $this->gagal('Data akun dari Portal tidak lengkap. Hubungi administrator.');
        }

        $user = User::where('portal_user_id', $portalUserId)->first();

        if (! $user) {
            $user = User::where('email', $email)->first();

            if (! $user) {
                return $this->gagal('Akun Anda belum terdaftar di Simagang. Hubungi admin Simagang.');
            }
            if ($user->portal_user_id !== null) {
                return $this->gagal('Email ini sudah tertaut dengan akun Portal lain. Hubungi admin Simagang.');
            }

            $user->forceFill(['portal_user_id' => $portalUserId])->save();
        }

        // Ganti sesi yang mungkin sedang aktif (akun lain) dengan akun dari portal.
        if (Auth::check()) {
            Auth::logout();
            $request->session()->invalidate();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return $this->redirectSesuaiRole($user);
    }

    private function redirectSesuaiRole(User $user): RedirectResponse
    {
        // Sama dengan AuthController::login
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        if ($user->isMentor()) {
            return redirect()->route('mentor.dashboard');
        }
        if ($user->isIntern()) {
            return redirect()->route('intern.dashboard');
        }
        if ($user->isInstitusi()) {
            return redirect()->route('institusi.dashboard');
        }
        if ($user->isIndustri()) {
            return redirect()->route('industri.dashboard');
        }

        Auth::logout();

        return $this->gagal('Role akun Anda tidak dikenali Simagang. Hubungi admin Simagang.');
    }

    private function gagal(string $pesan): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => $pesan]);
    }
}
