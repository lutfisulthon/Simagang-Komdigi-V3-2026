<?php

namespace App\Services;

use App\Models\Industri;
use App\Models\Institusi;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\MitraApprovedNotification;
use App\Notifications\MitraRejectedNotification;
use App\Notifications\MitraSubmittedNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Approval akun mitra: satu-satunya tempat yang mengubah status verifikasi.
 * Bentuk data untuk view mengikuti docs/approval-mitra/kontrak-frontend.md.
 */
class MitraVerifikasiService
{
    public const ALASAN_CEPAT = [
        'industri' => [
            'NIB tidak terdaftar atau tidak sesuai di OSS.',
            'Kontak penanggung jawab tidak dapat dihubungi.',
            'Bukan lembaga resmi atau data lembaga tidak jelas.',
        ],
        'institusi' => [
            'Nomor identitas institusi tidak sesuai data PDDikti/Dapodik.',
            'Kontak penanggung jawab tidak dapat dihubungi.',
            'Bukan lembaga resmi atau data lembaga tidak jelas.',
        ],
    ];

    /** Status di database => status di tampilan. */
    private const STATUS_TAMPIL = ['pending' => 'menunggu'];

    public static function mitraMilik(?User $user): Industri|Institusi|null
    {
        return match (true) {
            ! $user => null,
            $user->isIndustri() => Industri::withoutGlobalScope(TenantScope::class)->where('user_id', $user->id)->first(),
            $user->isInstitusi() => Institusi::where('user_id', $user->id)->first(),
            default => null,
        };
    }

    // ── Data untuk tampilan ─────────────────────────────────────

    /** Data verifikasi akun mitra yang login; akun tanpa profil dianggap draf. */
    public function untukUser(User $user): array
    {
        $mitra = self::mitraMilik($user) ?? ($user->isIndustri() ? new Industri : new Institusi);
        $mitra->setRelation('user', $user);

        return $this->data($mitra);
    }

    public function data(Industri|Institusi $mitra): array
    {
        $industri = $mitra instanceof Industri;
        $user = $mitra->user;
        $status = self::STATUS_TAMPIL[$mitra->status] ?? $mitra->status;

        $riwayat = $mitra->exists ? $mitra->riwayatVerifikasi()->get()->map(fn ($r) => [
            'event' => $r->event, 'at' => $r->created_at?->toIso8601String(), 'by' => $r->actor_name, 'note' => $r->note,
        ])->all() : [];

        return [
            'key' => ($industri ? 'industri-' : 'institusi-') . $mitra->id,
            'status' => $status,
            'locked' => ! $mitra->sudahDisetujui(),
            'jenis' => $industri ? 'industri' : 'institusi',
            'nama' => ($industri ? $mitra->nama_industri : $mitra->nama_institusi) ?? $user?->name ?? '-',
            'logo' => $industri && $mitra->logo_industri ? asset('storage/' . $mitra->logo_industri) : null,
            'kota' => $industri ? $mitra->kota_kabupaten : null,
            'pic' => [$user?->name ?? '-', $user?->email ?? '-'],
            'completion' => $mitra->profileCompletion(),
            'profil' => $industri ? [
                'Jenis lembaga' => $mitra->jenis_lembaga ? ucfirst($mitra->jenis_lembaga) : null,
                'Bidang usaha' => $mitra->bidang_industri,
                'Deskripsi' => $mitra->deskripsi_industri,
                'Alamat' => $mitra->alamat_industri,
                'Email' => $mitra->email_industri,
                'Nomor telepon' => $mitra->nomor_telepon_industri,
                'NIB' => $mitra->nib,
            ] : [
                'Jenis institusi' => $mitra->jenis_institusi ? ucfirst($mitra->jenis_institusi) : null,
                'NPSN / Kode PT' => $mitra->nomor_identitas,
                'Fakultas' => $mitra->fakultas,
                'Jurusan / departemen' => $mitra->departemen,
                'Telepon' => $mitra->no_hp,
            ],
            'submitted_at' => $mitra->submitted_at?->toIso8601String(),
            'reviewed_at' => $mitra->reviewed_at?->toIso8601String(),
            'reviewer' => $mitra->reviewed_at ? ($mitra->peninjau?->name ?? 'Sistem') : null,
            'reason' => $mitra->rejection_reason,
            'history' => [
                ['event' => 'dibuat', 'at' => $user?->created_at?->toIso8601String(), 'by' => $user?->name ?? '-', 'note' => null],
                ...$riwayat,
            ],
            'profile_url' => $industri ? route('industri.profile.create') : route('institusi.profile.edit'),
            'dashboard_url' => $industri ? route('industri.dashboard') : route('institusi.dashboard'),
        ];
    }

    // ── Antrean admin ───────────────────────────────────────────

    /** Semua industri (tanpa kantor BBLSDM sendiri), terlepas dari penyaring tenant yang sedang aktif. */
    private function industri(): Builder
    {
        $pusat = Tenant::industriPusat()?->id;

        return Industri::withoutGlobalScope(TenantScope::class)->when($pusat, fn ($q) => $q->whereKeyNot($pusat));
    }

    /** @return array{menunggu: int, disetujui: int, ditolak: int, semua: int} */
    public function jumlah(): array
    {
        $n = [];
        foreach ([$this->industri(), Institusi::query()] as $query) {
            foreach ($query->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status') as $status => $total) {
                $n[$status] = ($n[$status] ?? 0) + (int) $total;
            }
        }

        $hasil = ['menunggu' => $n['pending'] ?? 0, 'disetujui' => $n['disetujui'] ?? 0, 'ditolak' => $n['ditolak'] ?? 0];

        return $hasil + ['semua' => array_sum($hasil)];
    }

    public function jumlahMenunggu(): int
    {
        return $this->industri()->where('status', 'pending')->count() + Institusi::where('status', 'pending')->count();
    }

    /**
     * Mitra yang sudah pernah mengajukan, sesuai filter dan sudah terurut.
     *
     * @return Collection<int, Industri|Institusi>
     */
    public function antrean(string $status, ?string $jenis, string $q): Collection
    {
        $db = array_search($status, self::STATUS_TAMPIL, true) ?: $status;
        $cari = '%' . addcslashes($q, '%_\\') . '%';

        $ambil = fn (Builder $query, string $kolomNama) => $query->with(['user', 'peninjau'])
            ->when($status === 'semua', fn ($x) => $x->where('status', '!=', 'draf'), fn ($x) => $x->where('status', $db))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where($kolomNama, 'like', $cari)
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $cari)->orWhere('email', 'like', $cari))))
            ->get();

        $semua = collect();
        if ($jenis !== 'institusi') {
            $semua = $semua->concat($ambil($this->industri(), 'nama_industri'));
        }
        if ($jenis !== 'industri') {
            $semua = $semua->concat($ambil(Institusi::query(), 'nama_institusi'));
        }

        // Yang menunggu: paling lama di atas. Lainnya: keputusan/pengajuan terbaru di atas.
        return $status === 'menunggu'
            ? $semua->sortBy(fn ($m) => $m->submitted_at?->timestamp ?? 0)->values()
            : $semua->sortByDesc(fn ($m) => max($m->submitted_at?->timestamp ?? 0, $m->reviewed_at?->timestamp ?? 0))->values();
    }

    public function cari(string $key): Industri|Institusi|null
    {
        if (! preg_match('/^(industri|institusi)-(\d+)$/', $key, $m)) {
            return null;
        }

        $mitra = $m[1] === 'industri' ? $this->industri()->find($m[2]) : Institusi::find($m[2]);

        return $mitra?->status === 'draf' ? null : $mitra;
    }

    // ── Perubahan status ────────────────────────────────────────

    /** Mitra mengajukan (ulang) verifikasi. False bila statusnya sudah berubah. */
    public function ajukan(Industri|Institusi $mitra, User $user): bool
    {
        $ulang = $mitra->status === 'ditolak';

        $berhasil = $this->ubah($mitra, ['draf', 'ditolak'], [
            'status' => 'pending',
            'submitted_at' => Carbon::now(),
            'reviewed_at' => null,
            'reviewed_by' => null,
            'rejection_reason' => null,
        ], $ulang ? 'diajukan_ulang' : 'diajukan', $user);

        if ($berhasil) {
            $data = $this->data($mitra);
            $this->kirim(User::role(Tenant::ROLE_PLATFORM)->get(), new MitraSubmittedNotification($data['key'], $data['nama'], $data['jenis'], $ulang, $user));
        }

        return $berhasil;
    }

    public function setujui(Industri|Institusi $mitra, User $admin): bool
    {
        $berhasil = $this->putuskan($mitra, $admin, 'disetujui', null);

        if ($berhasil) {
            $this->kirim($mitra->user, new MitraApprovedNotification($admin));
        }

        return $berhasil;
    }

    public function tolak(Industri|Institusi $mitra, User $admin, string $alasan): bool
    {
        $berhasil = $this->putuskan($mitra, $admin, 'ditolak', $alasan);

        if ($berhasil) {
            $this->kirim($mitra->user, new MitraRejectedNotification($admin, $alasan));
        }

        return $berhasil;
    }

    /** Mitra yang ditambahkan langsung oleh admin tidak perlu antre. */
    public function setujuiLangsung(Industri|Institusi $mitra, User $admin): void
    {
        $this->ubah($mitra, ['draf', 'pending', 'disetujui'], [
            'status' => 'disetujui', 'reviewed_at' => Carbon::now(), 'reviewed_by' => $admin->id,
        ], 'disetujui', $admin, 'Ditambahkan langsung oleh admin.');
    }

    private function putuskan(Industri|Institusi $mitra, User $admin, string $status, ?string $alasan): bool
    {
        return $this->ubah($mitra, ['pending'], [
            'status' => $status,
            'reviewed_at' => Carbon::now(),
            'reviewed_by' => $admin->id,
            'rejection_reason' => $alasan,
        ], $status, $admin, $alasan);
    }

    /** Baris dikunci dulu, supaya dua admin yang memutuskan bersamaan tidak saling menimpa. */
    private function ubah(Industri|Institusi $mitra, array $dari, array $nilai, string $event, User $pelaku, ?string $catatan = null): bool
    {
        return DB::transaction(function () use ($mitra, $dari, $nilai, $event, $pelaku, $catatan) {
            $status = $mitra->newQueryWithoutScopes()->whereKey($mitra->getKey())->lockForUpdate()->value('status');

            if (! in_array($status, $dari, true)) {
                return false;
            }

            $mitra->forceFill($nilai)->save();
            $mitra->unsetRelation('peninjau');
            $mitra->riwayatVerifikasi()->create([
                'event' => $event, 'actor_id' => $pelaku->id, 'actor_name' => $pelaku->name, 'note' => $catatan,
            ]);

            return true;
        });
    }

    /** Notifikasi gagal terkirim tidak boleh membatalkan keputusan yang sudah tersimpan. */
    private function kirim($penerima, $notifikasi): void
    {
        if ($penerima) {
            rescue(fn () => Notification::send($penerima, $notifikasi));
        }
    }
}
