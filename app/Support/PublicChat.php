<?php

namespace App\Support;

use App\Events\PublicChatEvent;
use App\Models\PublicChatMessage;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Aturan bersama Chat Publik: peran tampilan, akses, dan pembersihan teks. */
class PublicChat
{
    /** Peran tampilan: admin, mentor, intern, institusi, industri. */
    public static function roleOf(?User $user): string
    {
        return match (true) {
            ! $user => 'intern',
            $user->isAdmin() || $user->isSuperAdmin() => 'admin',
            $user->isMentor() => 'mentor',
            $user->isInstitusi() => 'institusi',
            $user->isIndustri() => 'industri',
            default => 'intern',
        };
    }

    /** Peran yang boleh memakai Chat Publik. Institusi tidak termasuk; industri harus sudah disetujui (lihat canAccess). */
    public const ALLOWED_ROLES = ['admin', 'mentor', 'intern', 'industri'];

    /** Boleh membaca dan menulis: peran termasuk ALLOWED_ROLES dan akunnya tidak nonaktif. */
    public static function canAccess(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $role = self::roleOf($user);

        // roleOf memakai 'intern' sebagai bawaan, jadi peran intern dipastikan lagi di sini.
        if ($role === 'intern' && ! $user->isIntern()) {
            return false;
        }

        // Akun industri = pengelola kantor: hanya yang sudah disetujui dan punya kantor.
        if ($role === 'industri' && $user->kantorPantauan() === null) {
            return false;
        }

        return in_array($role, self::ALLOWED_ROLES, true) && ! self::isBlocked($user);
    }

    /**
     * User nonaktif tidak boleh membaca maupun menulis: peserta magang / mentor / institusi / industri
     * yang profilnya ditandai is_active = false. Admin selalu boleh.
     */
    public static function isBlocked(User $user): bool
    {
        $profile = match (self::roleOf($user)) {
            'admin' => null,
            'mentor' => $user->mentor,
            'institusi' => $user->institusi,
            'industri' => $user->industri,
            default => $user->intern,
        };

        return ($profile !== null && $profile->is_active !== null && ! (bool) $profile->is_active)
            || $user->kantorDinonaktifkan();
    }

    /**
     * Bersihkan teks: buang karakter kontrol dan penimpa arah teks, satukan baris baru,
     * ringkas baris kosong beruntun, lalu trim. Teks tetap polos (HTML tidak diproses).
     */
    public static function clean(?string $text): string
    {
        $text = (string) $text;
        if (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        }

        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}\x{007F}-\x{009F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $text) ?? '';
        $text = preg_replace("/[ \t]+\n/u", "\n", $text) ?? '';
        $text = preg_replace("/\n{3,}/u", "\n\n", $text) ?? '';

        return trim($text);
    }

    public static function containsLink(string $text): bool
    {
        return (bool) preg_match(
            '~(https?://|www\.|\b[a-z0-9-]+(\.[a-z0-9-]+)*\.(com|net|org|id|co|io|me|ly|xyz|info|biz|site|online|link|app|dev|top|click|ru|cn|tk)(/|\b))~iu',
            $text,
        );
    }

    /** Kantor yang ruang obrolannya dipakai user ini. Akun tanpa kantor (mis. super admin) memakai ruang BBLSDM. */
    public static function kantorId(User $user): int
    {
        return (int) ($user->tenant_id ?? Tenant::pusat()?->id);
    }

    /**
     * Ruang yang dibuka lewat ?kantor=: id kantor, atau null untuk semua kantor. Hanya super admin yang bisa
     * membuka dan menulis di ruang kantor lain. Tulisan dari "semua kantor" masuk ke ruang kantorId().
     */
    public static function ruang(User $user, mixed $kantor): ?int
    {
        if (! $user->isSuperAdmin() || ! is_scalar($kantor)) {
            return self::kantorId($user);
        }

        return match (true) {
            $kantor === KantorDilihat::SEMUA => null,
            KantorDilihat::daftar()->has((int) $kantor) => (int) $kantor,
            default => self::kantorId($user),
        };
    }

    /** Pesan satu ruang, atau semua ruang bila null. */
    public static function pesanRuang(?int $ruang): Builder
    {
        return $ruang === null ? PublicChatMessage::query() : self::pesan($ruang);
    }

    /** Pesan di ruang satu kantor (pesan lama tanpa kantor ikut BBLSDM). */
    public static function pesan(int $kantorId): Builder
    {
        return Tenant::saringKantor(PublicChatMessage::query(), $kantorId);
    }

    /** Nama channel realtime ruang kantor. BBLSDM tetap "public-chat" agar aplikasi mobile yang sudah terpasang tidak putus. */
    public static function channel(int $kantorId): string
    {
        return $kantorId === (int) Tenant::pusat()?->id ? 'public-chat' : 'public-chat.' . $kantorId;
    }

    /**
     * Kirim event realtime ke ruang satu kantor. Kegagalan (mis. server Reverb mati) hanya dicatat di log:
     * pesan tetap tersimpan dan klien tetap menerimanya lewat polling.
     */
    public static function broadcast(int $kantorId, string $type, array $payload = []): void
    {
        // Tanpa return: PendingBroadcast dikirim saat objeknya dibuang, jadi harus terjadi di dalam rescue.
        rescue(function () use ($kantorId, $type, $payload) {
            broadcast(new PublicChatEvent(self::channel($kantorId), $type, $payload));
        });
    }

    /** Seluruh pengumuman aktif di ruang kantor (null = semua kantor), terbaru disematkan lebih dulu. */
    public static function pins(?int $kantorId): array
    {
        return self::pesanRuang($kantorId)->activePins()
            ->with('user.roles')
            ->orderByDesc('pinned_at')
            ->orderByDesc('id')
            ->get()
            ->map->toChatArray()
            ->values()
            ->all();
    }
}
