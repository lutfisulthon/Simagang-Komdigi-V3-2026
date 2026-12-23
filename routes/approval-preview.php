<?php

/*
|--------------------------------------------------------------------------
| PREVIEW LOKAL: Alur approval mitra (industri + pendidikan)
|--------------------------------------------------------------------------
| Hanya dimuat saat APP_ENV=local (lihat akhir routes/web.php). Frontend saja:
| data disimpan di cache file supaya akun mitra dan akun admin (sesi berbeda)
| melihat keadaan yang sama. Tidak ada tabel atau controller yang diubah.
|
| Kontrak data untuk backend: docs/approval-mitra/kontrak-frontend.md
|
| Bila file ini tidak dimuat (produksi), semua view memakai `?? null` sehingga
| perilaku aplikasi sama persis dengan sebelumnya.
*/

use App\Models\Industri;
use App\Models\Institusi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

if (! class_exists('ApprovalPreview')) {
    final class ApprovalPreview
    {
        private const KEY = 'approval-preview:v1';

        public const STATUSES = ['draf', 'menunggu', 'disetujui', 'ditolak'];

        /** Daftar centang yang harus dipenuhi admin sebelum menyetujui (kunci => teks). Backend: kontrak §3. */
        public const CHECKLIST = [
            'industri' => [
                'nib' => 'NIB terdaftar dan cocok dengan nama perusahaan di OSS',
                'kontak' => 'Email dan telepon perusahaan bisa dihubungi',
                'identitas' => 'Nama dan alamat jelas, bukan akun percobaan',
                'duplikat' => 'Bukan data ganda dari mitra yang sudah terdaftar',
            ],
            'institusi' => [
                'npsn' => 'NPSN atau kode PT cocok di Dapodik/PDDikti',
                'kontak' => 'Penanggung jawab dan emailnya wajar dan bisa dihubungi',
                'identitas' => 'Nama dan data institusi jelas, bukan akun percobaan',
                'duplikat' => 'Bukan data ganda dari mitra yang sudah terdaftar',
            ],
        ];

        /**
         * Akun institusi yang dibuat sebelum waktu ini dianggap sudah disetujui (data lama). Tabel institusis
         * belum punya kolom status, jadi preview tidak bisa membedakan akun lama dan baru dengan cara lain.
         * Backend asli tidak butuh ini: akun baru langsung berstatus draf.
         */
        public const LEGACY_CUTOFF = '2026-12-22 22:00:00';

        /** Batas hari menunggu sebelum pengajuan ditandai terlambat. */
        public const LATE_DAYS = 3;

        public static function isLate(?string $submittedAt): bool
        {
            return $submittedAt && Carbon::parse($submittedAt)->lt(Carbon::now()->subDays(self::LATE_DAYS));
        }

        public const REJECT_REASONS = [
            'NIB tidak terdaftar atau tidak sesuai di OSS.',
            'Nomor identitas institusi tidak sesuai data PDDikti/Dapodik.',
            'Kontak penanggung jawab tidak dapat dihubungi.',
            'Bukan lembaga resmi atau data lembaga tidak jelas.',
        ];

        /* ── Penyimpanan ─────────────────────────────────────────── */

        public static function state(): array
        {
            return Cache::store('file')->get(self::KEY) ?? self::seed();
        }

        public static function save(array $state): void
        {
            Cache::store('file')->forever(self::KEY, $state);
        }

        public static function reset(): void
        {
            Cache::store('file')->forget(self::KEY);
        }

        private static function seed(): array
        {
            $d = fn (string $rel) => Carbon::now()->modify($rel)->toIso8601String();
            $mock = [
                ['key' => 'm-101', 'jenis' => 'industri', 'nama' => 'PT Nusa Cloud Teknologi', 'kota' => 'Kota Makassar', 'pic' => ['Rizal Hamid', 'rizal@nusacloud.co.id'], 'status' => 'menunggu', 'submitted_at' => $d('-2 days'),
                    'profil' => ['Jenis lembaga' => 'Swasta', 'Bidang usaha' => 'Komputasi awan & hosting', 'Deskripsi' => 'Penyedia layanan cloud dan pusat data untuk UMKM di Indonesia Timur.', 'Alamat' => 'Jl. A. P. Pettarani No. 18', 'Email' => 'halo@nusacloud.co.id', 'Telepon' => '0411-889120', 'NIB' => '9120301884512']],
                ['key' => 'm-102', 'jenis' => 'institusi', 'nama' => 'Politeknik Negeri Ujung Pandang', 'kota' => 'Kota Makassar', 'pic' => ['Dr. Andi Mappaware', 'humas@poliupg.ac.id'], 'status' => 'menunggu', 'submitted_at' => $d('-1 day'),
                    'profil' => ['Jenis institusi' => 'Perguruan Tinggi', 'Kode PT (PDDikti)' => '005005', 'Fakultas' => '-', 'Jurusan' => 'Teknik Elektro', 'Telepon' => '0812-4455-1200']],
                ['key' => 'm-103', 'jenis' => 'institusi', 'nama' => 'SMK Telkom Makassar', 'kota' => 'Kota Makassar', 'pic' => ['Nurhayati', 'hubin@smktelkom-mks.sch.id'], 'status' => 'menunggu', 'submitted_at' => $d('-5 hours'),
                    'profil' => ['Jenis institusi' => 'SMK', 'NPSN' => '40311874', 'Kompetensi keahlian' => 'Teknik Jaringan Komputer & Telekomunikasi', 'Telepon' => '0852-9900-1122']],
                ['key' => 'm-104', 'jenis' => 'industri', 'nama' => 'CV Sulawesi Kreatif Digital', 'kota' => 'Kabupaten Gowa', 'pic' => ['Fadli Rahman', 'fadli@sulkreatif.id'], 'status' => 'menunggu', 'submitted_at' => $d('-3 days'),
                    'profil' => ['Jenis lembaga' => 'Swasta', 'Bidang usaha' => 'Desain & pemasaran digital', 'Deskripsi' => 'Studio kreatif untuk konten media sosial dan branding.', 'Alamat' => 'Jl. Poros Malino Km 3', 'Email' => 'studio@sulkreatif.id', 'Telepon' => '0813-4100-7788', 'NIB' => '1208220004431']],
                ['key' => 'm-105', 'jenis' => 'institusi', 'nama' => 'Universitas Negeri Makassar', 'kota' => 'Kota Makassar', 'pic' => ['Prof. Hasnah', 'kerjasama@unm.ac.id'], 'status' => 'disetujui', 'submitted_at' => $d('-12 days'), 'reviewed_at' => $d('-10 days'), 'reviewer' => 'Super Admin',
                    'profil' => ['Jenis institusi' => 'Perguruan Tinggi', 'Kode PT (PDDikti)' => '001037', 'Fakultas' => 'Teknik', 'Jurusan' => 'Teknik Informatika', 'Telepon' => '0411-865677']],
                ['key' => 'm-106', 'jenis' => 'industri', 'nama' => 'PT Media Celebes Nusantara', 'kota' => 'Kota Parepare', 'pic' => ['Yusuf Said', 'yusuf@celebesmedia.id'], 'status' => 'disetujui', 'submitted_at' => $d('-16 days'), 'reviewed_at' => $d('-14 days'), 'reviewer' => 'Admin Data',
                    'profil' => ['Jenis lembaga' => 'Swasta', 'Bidang usaha' => 'Media & penyiaran', 'Deskripsi' => 'Grup media lokal: radio, portal berita, dan produksi video.', 'Alamat' => 'Jl. Bau Massepe No. 41', 'Email' => 'redaksi@celebesmedia.id', 'Telepon' => '0421-22190', 'NIB' => '8120001233019']],
                ['key' => 'm-107', 'jenis' => 'industri', 'nama' => 'Koperasi Digital Sejahtera', 'kota' => 'Kabupaten Maros', 'pic' => ['Sitti Aminah', 'kds.maros@gmail.com'], 'status' => 'ditolak', 'submitted_at' => $d('-8 days'), 'reviewed_at' => $d('-6 days'), 'reviewer' => 'Super Admin',
                    'reason' => 'NIB tidak terdaftar atau tidak sesuai di OSS.',
                    'profil' => ['Jenis lembaga' => 'Koperasi', 'Bidang usaha' => 'Simpan pinjam', 'Deskripsi' => '-', 'Alamat' => 'Jl. Poros Maros–Makassar', 'Email' => 'kds.maros@gmail.com', 'Telepon' => '0857-1111-2020', 'NIB' => '0000000000000']],
                ['key' => 'm-108', 'jenis' => 'institusi', 'nama' => 'Akademi Teknik Mandiri', 'kota' => 'Kota Palopo', 'pic' => ['Ahmad Yani', 'atm.palopo@yahoo.com'], 'status' => 'ditolak', 'submitted_at' => $d('-9 days'), 'reviewed_at' => $d('-7 days'), 'reviewer' => 'Admin Full',
                    'reason' => 'Nomor identitas institusi tidak sesuai data PDDikti/Dapodik.',
                    'profil' => ['Jenis institusi' => 'Perguruan Tinggi', 'Kode PT (PDDikti)' => '999999', 'Fakultas' => '-', 'Jurusan' => 'Teknik Mesin', 'Telepon' => '0812-0000-0000']],
            ];
            foreach ($mock as &$m) {
                $m['history'] = array_values(array_filter([
                    ['event' => 'dibuat', 'at' => Carbon::parse($m['submitted_at'])->subHours(3)->toIso8601String(), 'by' => $m['pic'][0]],
                    ['event' => 'diajukan', 'at' => $m['submitted_at'], 'by' => $m['pic'][0]],
                    isset($m['reviewed_at']) ? ['event' => $m['status'], 'at' => $m['reviewed_at'], 'by' => $m['reviewer'], 'note' => $m['reason'] ?? null] : null,
                ]));
            }

            return ['mock' => $mock, 'live' => [], 'notifs' => [], 'seq' => 0];
        }

        /* ── Akun mitra yang login ───────────────────────────────── */

        public static function isMitra(?User $u): bool
        {
            return $u && ($u->isIndustri() || $u->isInstitusi());
        }

        /** Keadaan approval untuk akun mitra (industri/institusi). */
        public static function forUser(User $u): array
        {
            $jenis = $u->isIndustri() ? 'industri' : 'institusi';
            $live = self::state()['live'][$u->id] ?? null;
            $profil = self::profile($u, $jenis);

            if (! $live) {
                // Tanpa catatan pengajuan: "menunggu" hanya lahir dari tombol Ajukan, bukan dari kolom bawaan.
                // Industri: status 'pending' di database hanya berarti belum diputuskan, jadi dianggap draf;
                // 'disetujui' (mis. ditambah admin lewat menu Mitra) dan 'ditolak' diikuti.
                // Institusi (tanpa kolom status): akun dibuat setelah LEGACY_CUTOFF = draf, yang lama = disetujui.
                $model = $profil['model'];
                $status = $jenis === 'industri'
                    ? (! $model ? 'draf' : (['disetujui' => 'disetujui', 'ditolak' => 'ditolak'][$model->status] ?? 'draf'))
                    : ($u->created_at && $u->created_at->gte(Carbon::parse(self::LEGACY_CUTOFF)) ? 'draf' : 'disetujui');
                $at = ($model?->updated_at ?? $u->created_at)?->toIso8601String();
                $live = ['status' => $status, 'history' => [
                    ['event' => 'dibuat', 'at' => $u->created_at?->toIso8601String(), 'by' => $u->name],
                ]];
                if ($status !== 'draf') {
                    $live['submitted_at'] = $at;
                    $live['history'][] = ['event' => 'diajukan', 'at' => $at, 'by' => $u->name];
                }
                if (in_array($status, ['disetujui', 'ditolak'], true)) {
                    $live['reason'] = $status === 'ditolak' ? 'Alasan tidak tercatat.' : null;
                    $live['history'][] = ['event' => $status, 'at' => $at, 'by' => 'Admin', 'note' => $live['reason']];
                    $live['reviewed_at'] = $at;
                    $live['reviewer'] = 'Admin';
                }
            }

            return array_merge($live, [
                'key' => 'u-' . $u->id,
                'user_id' => $u->id,
                'jenis' => $jenis,
                'nama' => $profil['nama'],
                'logo' => $profil['logo'],
                'kota' => $profil['kota'],
                'pic' => [$u->name, $u->email],
                'completion' => $profil['completion'],
                'profil' => $profil['fields'],
                'locked' => $live['status'] !== 'disetujui',
                'profile_url' => $jenis === 'industri' ? route('industri.profile.create') : route('institusi.profile.edit'),
                'dashboard_url' => $jenis === 'industri' ? route('industri.dashboard') : route('institusi.dashboard'),
            ]);
        }

        /** Data profil + kelengkapan, dibaca dari tabel asli (tanpa mengubahnya). */
        private static function profile(User $u, string $jenis): array
        {
            if ($jenis === 'industri') {
                $m = Industri::where('user_id', $u->id)->first();
                $completion = $m ? $m->profileCompletion() : ['percent' => 0, 'missing' => array_values(Industri::PROFILE_FIELDS)];
                $fields = [];
                foreach (Industri::PROFILE_FIELDS as $col => $label) {
                    if ($col === 'nama_industri' || $col === 'logo_industri' || $col === 'kota_kabupaten') continue;
                    $fields[$label] = $m?->{$col} ?: null;
                }

                return ['model' => $m, 'nama' => $m->nama_industri ?? $u->name, 'logo' => $m?->logo_industri ? asset('storage/' . $m->logo_industri) : null,
                    'kota' => $m->kota_kabupaten ?? null, 'completion' => $completion, 'fields' => $fields];
            }

            $m = Institusi::where('user_id', $u->id)->first();
            $wajib = ['nama_institusi' => 'Nama institusi', 'jenis_institusi' => 'Jenis institusi', 'nomor_identitas' => 'NPSN / Kode PT', 'no_hp' => 'Nomor telepon'];
            $missing = [];
            foreach ($wajib as $col => $label) {
                if (blank($m?->{$col})) $missing[] = $label;
            }

            return ['model' => $m, 'nama' => $m->nama_institusi ?? $u->name, 'logo' => null, 'kota' => null,
                'completion' => ['percent' => (int) round((count($wajib) - count($missing)) / count($wajib) * 100), 'missing' => $missing],
                'fields' => ['Jenis institusi' => $m->jenis_institusi ?? null, 'NPSN / Kode PT' => $m->nomor_identitas ?? null,
                    'Fakultas' => $m->fakultas ?? null, 'Jurusan / departemen' => $m->departemen ?? null, 'Telepon' => $m->no_hp ?? null]];
        }

        /** Ubah keadaan akun mitra (dipakai tombol ajukan dan panel simulasi). */
        public static function setLive(User $u, string $status, array $event, array $extra = []): void
        {
            $state = self::state();
            $current = self::forUser($u);
            $history = $current['history'] ?? [];
            $history[] = $event;
            $state['live'][$u->id] = array_merge(
                ['status' => $status, 'history' => $history, 'submitted_at' => $current['submitted_at'] ?? null],
                array_intersect_key($current, array_flip(['reviewed_at', 'reviewer', 'reason'])),
                $extra
            );
            self::save($state);
        }

        /* ── Antrean admin ───────────────────────────────────────── */

        /** Semua pengajuan: data contoh + akun mitra asli yang sudah pernah mengajukan. */
        public static function queue(): array
        {
            $state = self::state();
            $rows = $state['mock'];
            // Semua akun mitra asli di database, termasuk yang baru mendaftar dan belum mengajukan (status draf).
            foreach (User::role(['industri', 'institusi'])->get() as $u) {
                $rows[] = self::forUser($u) + ['is_live' => true];
            }
            foreach ($rows as &$r) {
                $r['completion'] ??= ['percent' => 100, 'missing' => []];
                $r['is_live'] ??= false;
                $r['late'] = $r['status'] === 'menunggu' && self::isLate($r['submitted_at'] ?? null);
            }
            // Terbaru dulu; akun draf (belum ada waktu pengajuan) memakai waktu akun dibuat.
            $when = fn ($r) => $r['submitted_at'] ?? ($r['history'][0]['at'] ?? '');
            usort($rows, fn ($a, $b) => strcmp($when($b), $when($a)));

            return $rows;
        }

        public static function find(string $key): ?array
        {
            return collect(self::queue())->firstWhere('key', $key);
        }

        /** Keputusan admin untuk satu pengajuan (contoh atau akun asli). */
        public static function decide(string $key, string $status, string $reviewer, ?string $reason, array $checks = []): ?array
        {
            $now = Carbon::now()->toIso8601String();
            $event = ['event' => $status, 'at' => $now, 'by' => $reviewer, 'note' => $reason];
            if ($checks) $event['checks'] = $checks; // teks daftar centang yang dipenuhi admin (jejak keputusan)

            if (str_starts_with($key, 'u-')) {
                $u = User::find((int) substr($key, 2));
                if (! self::isMitra($u)) return null;
                self::setLive($u, $status, $event, ['reviewed_at' => $now, 'reviewer' => $reviewer, 'reason' => $reason]);
                self::notify('u:' . $u->id, [
                    'type' => $status === 'disetujui' ? 'mitra_approved' : 'mitra_rejected',
                    'title' => $status === 'disetujui' ? 'Akun mitra Anda disetujui' : 'Pengajuan akun mitra ditolak',
                    'body' => $status === 'disetujui' ? 'Semua menu sudah bisa dipakai.' : 'Alasan: ' . $reason,
                    'url' => route('mitra.verifikasi.show'),
                    'actor' => ['name' => $reviewer, 'avatar_url' => null],
                ]);

                return self::find($key);
            }

            $state = self::state();
            foreach ($state['mock'] as &$m) {
                if ($m['key'] !== $key) continue;
                $m['status'] = $status;
                $m['reviewed_at'] = $now;
                $m['reviewer'] = $reviewer;
                $m['reason'] = $reason;
                $m['history'][] = $event;
            }
            self::save($state);

            return self::find($key);
        }

        /* ── Notifikasi lonceng (contoh) ─────────────────────────── */

        public static function notify(string $target, array $n): void
        {
            $state = self::state();
            $state['seq'] = ($state['seq'] ?? 0) + 1;
            array_unshift($state['notifs'], array_merge($n, [
                'id' => 'ap-' . $state['seq'],
                'target' => $target,
                'read_at' => null,
                'created_at' => Carbon::now()->toIso8601String(),
            ]));
            $state['notifs'] = array_slice($state['notifs'], 0, 30);
            self::save($state);
        }

        /** Notifikasi contoh untuk user yang login (admin menerima semua yang bertarget 'admin'). */
        public static function notifsFor(User $u): array
        {
            $targets = array_filter(['u:' . $u->id, $u->isAdmin() ? 'admin' : null]);

            return array_values(array_map(
                fn ($n) => array_diff_key($n, ['target' => 1]),
                array_filter(self::state()['notifs'], fn ($n) => in_array($n['target'], $targets, true))
            ));
        }

        /* ── Bantuan tampilan ────────────────────────────────────── */

        public static function statusMeta(string $status): array
        {
            return [
                'draf' => ['Belum diajukan', 'tone-slate', 'fa-pen-to-square'],
                'menunggu' => ['Menunggu verifikasi', 'tone-amber', 'fa-hourglass-half'],
                'disetujui' => ['Disetujui', 'tone-green', 'fa-circle-check'],
                'ditolak' => ['Ditolak', 'tone-rose', 'fa-circle-xmark'],
            ][$status] ?? [ucfirst($status), 'tone-slate', 'fa-circle'];
        }

        public static function eventLabel(string $event): string
        {
            return [
                'dibuat' => 'Akun dibuat',
                'diajukan' => 'Mengajukan verifikasi',
                'diajukan_ulang' => 'Mengajukan ulang verifikasi',
                'disetujui' => 'Disetujui admin',
                'ditolak' => 'Ditolak admin',
                'menunggu' => 'Menunggu verifikasi',
                'draf' => 'Kembali ke draf',
            ][$event] ?? ucfirst($event);
        }
    }
}

/* ── View composer: data approval untuk layout, sidebar, dan dashboard ── */

View::composer('layouts.app', function ($view) {
    $u = auth()->user();
    if (! $u || ! (ApprovalPreview::isMitra($u) || $u->isAdmin())) return;
    $view->with('approvalNotifs', ApprovalPreview::notifsFor($u));
});

View::composer([
    'layouts.partials.industri-nav', 'layouts.partials.institusi-nav',
    'industri.dashboard', 'institusi.dashboard',
], function ($view) {
    $u = auth()->user();
    if (ApprovalPreview::isMitra($u)) {
        $view->with('mitraApproval', ApprovalPreview::forUser($u));
    }
});

// Dashboard admin: ringkasan antrean (pengajuan terbaru di atas, maks. 4). Yang lewat 3 hari tetap ditandai dan dihitung di judul.
View::composer('admin.dashboard', function ($view) {
    $waiting = collect(ApprovalPreview::queue())->where('status', 'menunggu')->sortByDesc('submitted_at')->values();
    $view->with('mitraQueue', [
        'count' => $waiting->count(),
        'late_count' => $waiting->filter(fn ($r) => ApprovalPreview::isLate($r['submitted_at'] ?? null))->count(),
        'draf_count' => collect(ApprovalPreview::queue())->where('status', 'draf')->count(),
        'items' => $waiting->take(4)->map(fn ($r) => [
            'key' => $r['key'], 'nama' => $r['nama'], 'jenis' => $r['jenis'],
            'submitted_at' => $r['submitted_at'], 'late' => ApprovalPreview::isLate($r['submitted_at'] ?? null),
        ])->all(),
    ]);
});

View::composer('layouts.partials.admin-nav', function ($view) {
    $view->with('mitraPendingCount', collect(ApprovalPreview::queue())->where('status', 'menunggu')->count());
});

/* ── Sisi mitra: status verifikasi + ajukan ─────────────────────────── */

Route::middleware('auth')->prefix('mitra/verifikasi')->name('mitra.verifikasi.')->group(function () {
    $mitraOnly = function () {
        abort_unless(ApprovalPreview::isMitra(auth()->user()), 403, 'Halaman ini khusus akun mitra.');
    };

    Route::get('/', function () use ($mitraOnly) {
        $mitraOnly();

        return view('mitra.verifikasi.show', ['approval' => ApprovalPreview::forUser(auth()->user())]);
    })->name('show');

    Route::post('/ajukan', function (Request $request) use ($mitraOnly) {
        $mitraOnly();
        $u = $request->user();
        $current = ApprovalPreview::forUser($u);

        $request->validate(['pernyataan' => ['accepted']], ['pernyataan.accepted' => 'Centang pernyataan kebenaran data terlebih dahulu.']);
        if (! in_array($current['status'], ['draf', 'ditolak'], true)) {
            return back()->with('error', 'Pengajuan Anda sedang diproses atau sudah disetujui.');
        }
        if ($current['completion']['percent'] < 100) {
            return back()->with('error', 'Lengkapi profil sampai 100% sebelum mengajukan verifikasi.');
        }

        $ulang = $current['status'] === 'ditolak';
        $now = Carbon::now()->toIso8601String();
        ApprovalPreview::setLive($u, 'menunggu', ['event' => $ulang ? 'diajukan_ulang' : 'diajukan', 'at' => $now, 'by' => $u->name],
            ['submitted_at' => $now, 'reason' => null, 'reviewed_at' => null, 'reviewer' => null]);
        ApprovalPreview::notify('admin', [
            'type' => 'mitra_submitted',
            'title' => ($ulang ? 'Pengajuan ulang: ' : '') . $current['nama'],
            'body' => ($current['jenis'] === 'industri' ? 'Mitra industri' : 'Mitra pendidikan') . ' menunggu verifikasi.',
            'url' => route('admin.verifikasi-mitra.show', 'u-' . $u->id),
            'actor' => ['name' => $u->name, 'avatar_url' => null],
        ]);

        return redirect()->route('mitra.verifikasi.show')
            ->with('success', 'Pengajuan verifikasi terkirim. Admin akan meninjau data Anda.');
    })->name('submit');

    // Simulasi cepat untuk uji tampilan (lokal saja).
    Route::post('/simulasi', function (Request $request) use ($mitraOnly) {
        $mitraOnly();
        $u = $request->user();
        $to = $request->validate(['status' => ['required', 'in:draf,menunggu,disetujui,ditolak,asli']])['status'];
        $state = ApprovalPreview::state();
        unset($state['live'][$u->id]);
        ApprovalPreview::save($state);
        if ($to !== 'asli') {
            // Riwayat dibuat ulang dari awal supaya tidak tercampur status asli di database.
            $t = fn (string $rel) => Carbon::now()->modify($rel)->toIso8601String();
            $history = [['event' => 'dibuat', 'at' => $u->created_at?->toIso8601String(), 'by' => $u->name]];
            $live = ['status' => $to, 'submitted_at' => null, 'reviewed_at' => null, 'reviewer' => null, 'reason' => null];
            if ($to !== 'draf') {
                $history[] = ['event' => 'diajukan', 'at' => $t('-1 day'), 'by' => $u->name];
                $live['submitted_at'] = $t('-1 day');
            }
            if (in_array($to, ['disetujui', 'ditolak'], true)) {
                $reason = $to === 'ditolak' ? ApprovalPreview::REJECT_REASONS[0] : null;
                $history[] = ['event' => $to, 'at' => $t('-1 hour'), 'by' => 'Super Admin', 'note' => $reason];
                $live = array_merge($live, ['reviewed_at' => $t('-1 hour'), 'reviewer' => 'Super Admin', 'reason' => $reason]);
            }
            $state = ApprovalPreview::state();
            $state['live'][$u->id] = $live + ['history' => $history];
            ApprovalPreview::save($state);
        }

        return redirect()->route('mitra.verifikasi.show')->with('success', 'Simulasi: status diubah ke "' . $to . '".');
    })->name('simulasi');
});

/* ── Sisi admin: antrean + tinjau ───────────────────────────────────── */

Route::middleware(['auth', 'admin'])->prefix('admin/verifikasi-mitra')->name('admin.verifikasi-mitra.')->group(function () {
    Route::get('/', function (Request $request) {
        $all = collect(ApprovalPreview::queue());
        $status = $request->query('status', 'menunggu');
        $status = in_array($status, ['menunggu', 'disetujui', 'ditolak', 'draf', 'semua'], true) ? $status : 'menunggu';
        $jenis = in_array($request->query('jenis'), ['industri', 'institusi'], true) ? $request->query('jenis') : null;
        $q = trim((string) $request->query('q'));

        $rows = $all
            // "Semua" = yang sudah diajukan; akun yang belum mengajukan punya tab sendiri.
            ->when($status === 'semua', fn ($c) => $c->where('status', '!=', 'draf'))
            ->when($status !== 'semua', fn ($c) => $c->where('status', $status))
            ->when($jenis, fn ($c) => $c->where('jenis', $jenis))
            ->when($q !== '', fn ($c) => $c->filter(fn ($r) => Str::contains(Str::lower($r['nama'] . ' ' . $r['pic'][0] . ' ' . $r['pic'][1]), Str::lower($q))))
            ->values();
        // Antrean menunggu: pengajuan terbaru di atas (queue() sudah mengurutkan terbaru dulu); yang lewat 3 hari ditandai di baris.

        $page = max(1, (int) $request->query('page', 1));
        $paginator = new LengthAwarePaginator($rows->forPage($page, 10)->values(), $rows->count(), 10, $page,
            ['path' => $request->url(), 'query' => $request->query()]);

        return view('admin.verifikasi-mitra.index', [
            'rows' => $paginator,
            'counts' => [
                'menunggu' => $all->where('status', 'menunggu')->count(),
                'disetujui' => $all->where('status', 'disetujui')->count(),
                'ditolak' => $all->where('status', 'ditolak')->count(),
                'draf' => $all->where('status', 'draf')->count(),
                'semua' => $all->where('status', '!=', 'draf')->count(),
            ],
            'status' => $status,
            'jenis' => $jenis,
            'q' => $q,
        ]);
    })->name('index');

    Route::get('/{key}', function (string $key) {
        $row = ApprovalPreview::find($key);
        abort_unless($row, 404);

        return view('admin.verifikasi-mitra.show', [
            'row' => $row,
            'reasons' => ApprovalPreview::REJECT_REASONS,
            'checklist' => ApprovalPreview::CHECKLIST[$row['jenis']],
            'late' => $row['status'] === 'menunggu' && ApprovalPreview::isLate($row['submitted_at'] ?? null),
        ]);
    })->name('show');

    Route::post('/{key}/setujui', function (Request $request, string $key) {
        $row = ApprovalPreview::find($key);
        abort_unless($row, 404);
        if ($row['status'] !== 'menunggu') return back()->with('error', 'Pengajuan ini sudah diputuskan.');

        // Semua poin daftar centang wajib dicentang; jejaknya disimpan bersama keputusan.
        $items = ApprovalPreview::CHECKLIST[$row['jenis']];
        $done = array_values(array_intersect(array_keys($items), (array) $request->input('cek', [])));
        if (count($done) < count($items)) {
            return back()->with('error', 'Centang semua poin pemeriksaan sebelum menyetujui.');
        }
        ApprovalPreview::decide($key, 'disetujui', $request->user()->name, null, array_values($items));

        return redirect()->route('admin.verifikasi-mitra.show', $key)
            ->with('success', $row['nama'] . ' disetujui. Mitra mendapat notifikasi dan semua menunya terbuka.');
    })->name('approve');

    Route::post('/{key}/tolak', function (Request $request, string $key) {
        $row = ApprovalPreview::find($key);
        abort_unless($row, 404);
        if ($row['status'] !== 'menunggu') return back()->with('error', 'Pengajuan ini sudah diputuskan.');
        $reason = $request->validate(
            ['alasan' => ['required', 'string', 'min:10', 'max:500']],
            ['alasan.required' => 'Tulis alasan penolakan.', 'alasan.min' => 'Alasan minimal 10 karakter supaya mitra tahu apa yang harus diperbaiki.']
        )['alasan'];
        ApprovalPreview::decide($key, 'ditolak', $request->user()->name, $reason);

        return redirect()->route('admin.verifikasi-mitra.show', $key)
            ->with('success', $row['nama'] . ' ditolak. Mitra mendapat notifikasi beserta alasannya.');
    })->name('reject');
});

// Kembalikan semua data contoh ke awal (lokal saja).
Route::middleware(['auth', 'admin'])->post('admin/verifikasi-mitra-reset', function () {
    ApprovalPreview::reset();

    return redirect()->route('admin.verifikasi-mitra.index')->with('success', 'Data contoh verifikasi mitra dikembalikan ke awal.');
})->name('admin.verifikasi-mitra.reset');
