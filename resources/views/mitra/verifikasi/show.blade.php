@extends('layouts.app')

@section('title', 'Status Verifikasi')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/mentor-dashboard.css') }}?v={{ @filemtime(public_path('css/pages/mentor-dashboard.css')) }}">
<link rel="stylesheet" href="{{ asset('css/pages/mitra-approval.css') }}?v={{ @filemtime(public_path('css/pages/mitra-approval.css')) }}">
@endpush

@section('content')
@php
    /** @var array $approval  lihat docs/approval-mitra/kontrak-frontend.md §2 */
    $a = $approval;
    $s = $a['status'];
    $steps = (require resource_path('views/mitra/verifikasi/_steps.php'))($a);
    [$sLabel, $sTone, $sIcon] = [
        'draf' => ['Belum diajukan', 'tone-slate', 'fa-pen-to-square'],
        'menunggu' => ['Menunggu verifikasi', 'tone-amber', 'fa-hourglass-half'],
        'disetujui' => ['Disetujui', 'tone-green', 'fa-circle-check'],
        'ditolak' => ['Ditolak', 'tone-rose', 'fa-circle-xmark'],
    ][$s];
    $pct = $a['completion']['percent'];
    $missing = $a['completion']['missing'];
    $isIndustri = $a['jenis'] === 'industri';
    $fmt = fn ($iso) => $iso ? \Illuminate\Support\Carbon::parse($iso)->locale('id')->translatedFormat('j F Y, H:i') : '-';
    $menus = $isIndustri
        ? ['fa-briefcase' => 'Lowongan Magang', 'fa-file-lines' => 'Pengajuan Magang', 'fa-user-graduate' => 'Peserta Magang', 'fa-calendar-check' => 'Absensi', 'fa-book-open' => 'Logbook', 'fa-award' => 'Mikro Skill', 'fa-file-signature' => 'Laporan Akhir']
        : ['fa-briefcase' => 'Lowongan Magang', 'fa-paper-plane' => 'Pengajuan Magang', 'fa-user-graduate' => 'Peserta Magang', 'fa-calendar-check' => 'Absensi', 'fa-book-open' => 'Logbook', 'fa-award' => 'Mikro Skill', 'fa-certificate' => 'Nilai'];
    $canSubmit = in_array($s, ['draf', 'ditolak'], true);
    $ready = $pct >= 100;
    $eventLabel = [
        'dibuat' => 'Akun dibuat', 'diajukan' => 'Mengajukan verifikasi', 'diajukan_ulang' => 'Mengajukan ulang verifikasi',
        'disetujui' => 'Disetujui admin', 'ditolak' => 'Ditolak admin', 'menunggu' => 'Menunggu verifikasi', 'draf' => 'Kembali ke draf',
    ];
    $eventTone = ['disetujui' => '#16a34a', 'ditolak' => '#e11d48', 'diajukan' => '#d97706', 'diajukan_ulang' => '#d97706', 'menunggu' => '#d97706'];
@endphp

<div class="mdash apv py-7">
    <div class="mdash-in max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Baris aksi di luar bagian native: tombolnya ikut filter mode gelap global --}}
        <div class="mdash-sec">
            <div class="page-actions a1" style="margin:0;">
                <a href="{{ $a['dashboard_url'] }}" class="page-back"><i class="fas fa-arrow-left"></i> Dashboard</a>
                <a href="{{ $a['profile_url'] }}" class="page-btn"><i class="fas fa-pen-to-square"></i> {{ $isIndustri ? 'Profil Perusahaan' : 'Profil Institusi' }}</a>
            </div>
        </div>

        <div class="mdash-sec apv" data-dm-native style="display:flex;flex-direction:column;gap:20px;">

            <div class="apv-grid">

                {{-- KIRI: status + langkah + aksi --}}
                <div class="m-card a2">
                    <div class="m-card__head">
                        <div class="m-ico {{ $sTone }}"><i class="fas fa-shield-halved"></i></div>
                        <div style="min-width:0;">
                            <h2 class="m-title">Verifikasi akun mitra</h2>
                            <p class="m-sub">{{ $a['nama'] }} · {{ $isIndustri ? 'Mitra industri' : 'Mitra pendidikan' }}</p>
                        </div>
                        <span class="s-badge {{ $sTone }}" style="margin-left:auto;"><i class="fas {{ $sIcon }}"></i> {{ $sLabel }}</span>
                    </div>
                    <div class="m-card__body">
                        <ol class="apv-steps" aria-label="Langkah verifikasi">
                            @foreach ($steps as $st)
                                <li class="is-{{ $st['state'] }}" @if (in_array($st['state'], ['now', 'wait', 'fail'])) aria-current="step" @endif>
                                    {{ $st['label'] }}<small>{{ $st['hint'] }}</small>
                                </li>
                            @endforeach
                        </ol>

                        {{-- Keterangan sesuai status --}}
                        @if ($s === 'draf')
                            <div class="apv-state {{ $ready ? 'tone-blue' : 'tone-amber' }}">
                                <span class="apv-state__ico"><i class="fas {{ $ready ? 'fa-paper-plane' : 'fa-list-check' }}"></i></span>
                                <div>
                                    <h3>{{ $ready ? 'Profil sudah lengkap, ajukan verifikasi' : 'Lengkapi profil sebelum mengajukan' }}</h3>
                                    <p>Admin SIMAGANG meninjau data {{ $isIndustri ? 'perusahaan' : 'institusi' }} Anda sebelum akun diaktifkan.
                                        Selama belum disetujui, Anda hanya bisa membuka dashboard, profil, dan halaman ini.</p>
                                </div>
                            </div>
                        @elseif ($s === 'menunggu')
                            <div class="apv-state tone-amber">
                                <span class="apv-state__ico"><i class="fas fa-hourglass-half"></i></span>
                                <div>
                                    <h3>Pengajuan sedang ditinjau admin</h3>
                                    <p>Dikirim <b>{{ $fmt($a['submitted_at'] ?? null) }}</b>. Biasanya selesai dalam 1–3 hari kerja.
                                        Hasilnya muncul di lonceng notifikasi. Data profil sebaiknya tidak diubah selama peninjauan.</p>
                                </div>
                            </div>
                        @elseif ($s === 'ditolak')
                            <div class="apv-state tone-rose">
                                <span class="apv-state__ico"><i class="fas fa-circle-xmark"></i></span>
                                <div>
                                    <h3>Pengajuan ditolak, perbaiki lalu ajukan ulang</h3>
                                    <p>Periksa alasan dari admin, perbaiki data di profil, lalu kirim ulang pengajuan di bawah.</p>
                                </div>
                            </div>
                            <div class="apv-reason">
                                <p class="apv-reason__lbl">Alasan dari admin</p>
                                <p>{{ $a['reason'] ?? '-' }}</p>
                                <small>{{ $a['reviewer'] ?? 'Admin' }} · {{ $fmt($a['reviewed_at'] ?? null) }}</small>
                            </div>
                        @else
                            <div class="apv-state tone-green">
                                <span class="apv-state__ico"><i class="fas fa-circle-check"></i></span>
                                <div>
                                    <h3>Akun mitra aktif</h3>
                                    <p>Disetujui oleh <b>{{ $a['reviewer'] ?? 'Admin' }}</b> pada {{ $fmt($a['reviewed_at'] ?? null) }}. Semua menu sudah bisa dipakai.</p>
                                </div>
                            </div>
                            <div class="apv-actions">
                                <a href="{{ $a['dashboard_url'] }}" class="apv-btn"><i class="fas fa-gauge-high"></i> Ke dashboard</a>
                                @if ($isIndustri && Route::has('industri.lowongan.create'))
                                    <a href="{{ route('industri.lowongan.create') }}" class="apv-btn apv-btn--soft"><i class="fas fa-plus"></i> Buat lowongan</a>
                                @endif
                            </div>
                        @endif

                        {{-- Kelengkapan profil + form ajukan --}}
                        @if ($canSubmit)
                            <p class="apv-sec-lbl">Kelengkapan profil · {{ $pct }}%</p>
                            <div class="idash-prog__track" style="height:8px;border-radius:99px;background:var(--track);overflow:hidden;">
                                <i style="display:block;height:100%;width:{{ $pct }}%;border-radius:inherit;background:linear-gradient(90deg,#2563eb,#22c55e);"></i>
                            </div>
                            @if ($missing)
                                <p class="apv-sec-lbl">Belum diisi</p>
                                <ul class="apv-check">
                                    @foreach ($missing as $m)
                                        <li class="is-miss"><i class="fas fa-circle-exclamation"></i> {{ $m }}</li>
                                    @endforeach
                                </ul>
                                <div class="apv-actions">
                                    <a href="{{ $a['profile_url'] }}" class="apv-btn"><i class="fas fa-pen-to-square"></i> Lengkapi profil</a>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('mitra.verifikasi.submit') }}" class="apv-form"
                                  x-data="{ ok: {{ old('pernyataan') ? 'true' : 'false' }}, sending: false }" x-on:submit="sending = true">
                                @csrf
                                <label class="apv-agree">
                                    <input type="checkbox" name="pernyataan" value="1" x-model="ok" @disabled(! $ready)>
                                    <span>Saya menyatakan data {{ $isIndustri ? 'perusahaan' : 'institusi' }} yang diisi benar dan bisa dipertanggungjawabkan,
                                        serta bersedia mengikuti ketentuan kerja sama SIMAGANG.</span>
                                </label>
                                @error('pernyataan') <p class="apv-err">{{ $message }}</p> @enderror
                                <div class="apv-actions">
                                    <button type="submit" class="apv-btn" :disabled="!ok || sending" @disabled(! $ready)
                                            @if (! $ready) title="Lengkapi profil sampai 100% terlebih dahulu" @endif>
                                        <i class="fas" :class="sending ? 'fa-spinner fa-spin' : 'fa-paper-plane'"></i>
                                        {{ $s === 'ditolak' ? 'Ajukan ulang verifikasi' : 'Ajukan verifikasi' }}
                                    </button>
                                    @if ($s === 'ditolak')
                                        <a href="{{ $a['profile_url'] }}" class="apv-btn apv-btn--soft"><i class="fas fa-pen-to-square"></i> Perbaiki profil</a>
                                    @endif
                                </div>
                            </form>
                        @endif
                    </div>
                </div>

                {{-- KANAN: akses menu + riwayat --}}
                <div class="m-stack a3">
                    <div class="m-card">
                        <div class="m-card__head">
                            <div class="m-ico tone-blue"><i class="fas fa-lock"></i></div>
                            <div>
                                <h2 class="m-title">Akses menu</h2>
                                <p class="m-sub">{{ $s === 'disetujui' ? 'Semua menu terbuka' : 'Terbuka setelah akun disetujui' }}</p>
                            </div>
                        </div>
                        <div class="m-card__body" style="padding-top:8px;">
                            <ul class="apv-access">
                                <li><i class="fas fa-gauge-high"></i><span>Dashboard</span><b class="is-open"><i class="fas fa-check"></i> Terbuka</b></li>
                                <li><i class="fas {{ $isIndustri ? 'fa-building' : 'fa-school' }}"></i><span>{{ $isIndustri ? 'Profil Perusahaan' : 'Profil Institusi' }}</span><b class="is-open"><i class="fas fa-check"></i> Terbuka</b></li>
                                @foreach ($menus as $ico => $label)
                                    <li><i class="fas {{ $ico }}"></i><span>{{ $label }}</span>
                                        @if ($s === 'disetujui')
                                            <b class="is-open"><i class="fas fa-check"></i> Terbuka</b>
                                        @else
                                            <b class="is-lock"><i class="fas fa-lock"></i> Terkunci</b>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>

                    <div class="m-card">
                        <div class="m-card__head">
                            <div class="m-ico tone-violet"><i class="fas fa-clock-rotate-left"></i></div>
                            <div>
                                <h2 class="m-title">Riwayat</h2>
                                <p class="m-sub">Jejak pengajuan dan keputusan admin</p>
                            </div>
                        </div>
                        <div class="m-card__body">
                            <ol class="apv-tl">
                                @foreach (array_reverse($a['history'] ?? []) as $h)
                                    <li style="--ti: {{ $eventTone[$h['event']] ?? '#2563eb' }};">
                                        <b>{{ $eventLabel[$h['event']] ?? ucfirst($h['event']) }}</b>
                                        <span>{{ $h['by'] ?? '-' }} · {{ $fmt($h['at'] ?? null) }}</span>
                                        @if (! empty($h['note']))<p>{{ $h['note'] }}</p>@endif
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    </div>

                    {{-- Hanya ada di preview lokal: pindah status tanpa menunggu admin --}}
                    @if (Route::has('mitra.verifikasi.simulasi'))
                        <div class="apv-sim">
                            <p><b>Simulasi (lokal)</b> · ubah status akun ini untuk menguji tampilan.</p>
                            <form method="POST" action="{{ route('mitra.verifikasi.simulasi') }}">
                                @csrf
                                @foreach (['draf' => 'Draf', 'menunggu' => 'Menunggu', 'ditolak' => 'Ditolak', 'disetujui' => 'Disetujui', 'asli' => 'Data asli'] as $k => $v)
                                    <button type="submit" name="status" value="{{ $k }}" class="{{ $k === $s ? 'is-on' : '' }}">{{ $v }}</button>
                                @endforeach
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
