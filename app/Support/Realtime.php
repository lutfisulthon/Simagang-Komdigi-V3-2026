<?php

namespace App\Support;

/**
 * Konfigurasi realtime (Laravel Reverb) untuk browser. Aktif bila BROADCAST_DRIVER=reverb dan REVERB_APP_KEY terisi.
 * Dipakai Workspace (layouts/partials/workspace-head), Chat Publik (public-chat.blade.php), dan CSP (SecurityHeaders).
 */
class Realtime
{
    public static function enabled(): bool
    {
        return config('broadcasting.default') === 'reverb'
            && ! empty(config('broadcasting.connections.reverb.key'));
    }

    /** { driver, key, host, port, scheme, scripts } atau null bila realtime mati. */
    public static function clientConfig(): ?array
    {
        if (! self::enabled()) {
            return null;
        }

        $options = config('broadcasting.connections.reverb.options', []);

        return [
            'driver' => 'reverb',
            'key' => config('broadcasting.connections.reverb.key'),
            'host' => $options['host'] ?? request()->getHost(),
            'port' => (int) ($options['port'] ?? 443),
            'scheme' => $options['scheme'] ?? 'https',
            'scripts' => [
                asset('vendor/echo/pusher.min.js'),
                asset('vendor/echo/echo.iife.js'),
            ],
        ];
    }

    /**
     * Konfigurasi untuk aplikasi mobile (GET /api/realtime/config): { driver, key, host, port, scheme } atau null.
     * REVERB_HOST "localhost" hanya berlaku di mesin server, jadi diganti host yang dipakai aplikasi
     * untuk memanggil API (mis. IP LAN saat uji di HP).
     */
    public static function mobileConfig(): ?array
    {
        $cfg = self::clientConfig();
        if (! $cfg) {
            return null;
        }

        if (in_array($cfg['host'], ['localhost', '127.0.0.1', '0.0.0.0', '::1'], true)) {
            $cfg['host'] = request()->getHost();
        }
        unset($cfg['scripts']);

        return $cfg;
    }

    /** Sumber tambahan untuk CSP connect-src, mis. "wss://ws.contoh.id:443". */
    public static function connectSource(): ?string
    {
        $cfg = self::clientConfig();
        if (! $cfg) {
            return null;
        }

        return ($cfg['scheme'] === 'https' ? 'wss' : 'ws') . '://' . $cfg['host'] . ':' . $cfg['port'];
    }
}
