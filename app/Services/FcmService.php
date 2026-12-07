<?php

namespace App\Services;

use App\Models\FcmToken;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Mengirim push notification ke aplikasi mobile lewat FCM HTTP v1 API.
 * Autentikasi memakai service account Firebase (JWT RS256 -> OAuth2 access token),
 * tanpa package tambahan. Token perangkat yang sudah tidak berlaku dihapus otomatis.
 */
class FcmService
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    private ?array $credentials = null;

    public function enabled(): bool
    {
        return $this->credentialsPath() !== null;
    }

    /**
     * Kirim ke semua perangkat milik user.
     *
     * @param  array<string, scalar|null>  $data  payload tambahan (nilai diubah ke string)
     */
    public function sendToUser(User $user, string $title, string $body, array $data = []): void
    {
        if (! $this->enabled()) {
            return;
        }

        foreach ($user->fcmTokens()->pluck('token') as $token) {
            $this->sendToToken($token, $title, $body, $data);
        }
    }

    /** @param  array<string, scalar|null>  $data */
    public function sendToToken(string $token, string $title, string $body, array $data = []): bool
    {
        try {
            $data = array_filter(array_map(fn ($v) => $v === null ? null : (string) $v, $data), fn ($v) => $v !== null);

            // Android: pesan data saja. Aplikasi yang menampilkan notifikasinya (ikon "S" +
            // logo SIMAGANG berwarna), baik saat terbuka, di background, maupun tertutup.
            // iOS tetap memakai notifikasi sistem lewat blok apns.
            $message = [
                'token' => $token,
                'data' => ['title' => $title, 'body' => $body] + $data,
                'android' => ['priority' => 'high'],
                'apns' => ['payload' => ['aps' => [
                    'alert' => ['title' => $title, 'body' => $body],
                    'sound' => 'default',
                ]]],
            ];

            $response = Http::withToken($this->accessToken())
                ->timeout(config('services.fcm.timeout', 5))
                ->post("https://fcm.googleapis.com/v1/projects/{$this->credentials()['project_id']}/messages:send", [
                    'message' => $message,
                ]);

            if ($response->successful()) {
                return true;
            }

            // Token sudah tidak terdaftar (aplikasi di-uninstall, data dihapus, dll.).
            $errorCode = data_get($response->json(), 'error.details.0.errorCode');
            if ($response->status() === 404 || $errorCode === 'UNREGISTERED'
                || ($response->status() === 400 && $errorCode === 'INVALID_ARGUMENT' && str_contains((string) $response->body(), 'registration token'))) {
                FcmToken::where('token', $token)->delete();
            } else {
                Log::warning('FCM send failed', ['status' => $response->status(), 'body' => $response->body()]);
            }
        } catch (Throwable $e) {
            Log::warning('FCM send error: ' . $e->getMessage());
        }

        return false;
    }

    private function accessToken(): string
    {
        $creds = $this->credentials();

        return Cache::remember('fcm_access_token_' . md5($creds['client_email']), now()->addMinutes(50), function () use ($creds) {
            $now = time();
            $jwt = $this->jwt([
                'iss' => $creds['client_email'],
                'scope' => self::SCOPE,
                'aud' => $creds['token_uri'] ?? 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ], $creds['private_key']);

            $response = Http::asForm()
                ->timeout(config('services.fcm.timeout', 5))
                ->post($creds['token_uri'] ?? 'https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            $token = $response->json('access_token');
            if (! $response->successful() || ! $token) {
                throw new RuntimeException('Gagal mendapat access token FCM: ' . $response->body());
            }

            return $token;
        });
    }

    private function jwt(array $claims, string $privateKey): string
    {
        $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $input = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])) . '.' . $b64(json_encode($claims));

        if (! openssl_sign($input, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Gagal menandatangani JWT FCM (private_key tidak valid).');
        }

        return $input . '.' . $b64($signature);
    }

    private function credentials(): array
    {
        if ($this->credentials !== null) {
            return $this->credentials;
        }

        $path = $this->credentialsPath() ?? throw new RuntimeException('File service account Firebase tidak ditemukan.');
        $creds = json_decode((string) file_get_contents($path), true);

        if (! is_array($creds) || empty($creds['project_id']) || empty($creds['client_email']) || empty($creds['private_key'])) {
            throw new RuntimeException('File service account Firebase tidak valid.');
        }

        return $this->credentials = $creds;
    }

    private function credentialsPath(): ?string
    {
        $path = (string) config('services.fcm.credentials');
        if ($path === '') {
            return null;
        }
        if (is_file($path)) {
            return $path;
        }

        return is_file(base_path($path)) ? base_path($path) : null;
    }
}
