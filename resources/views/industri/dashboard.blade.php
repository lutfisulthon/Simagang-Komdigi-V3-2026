@extends('layouts.app')

@section('title', 'Dashboard Industri')

@push('styles')
{{-- Kartu, tabel, dan palet gelap/terang dipakai bersama dashboard mentor supaya tampilannya seragam. --}}
<link rel="stylesheet" href="{{ asset('css/pages/mentor-dashboard.css') }}?v={{ @filemtime(public_path('css/pages/mentor-dashboard.css')) }}">
<link rel="stylesheet" href="{{ asset('css/pages/industri-dashboard.css') }}?v={{ @filemtime(public_path('css/pages/industri-dashboard.css')) }}">
@isset($mitraApproval)
<link rel="stylesheet" href="{{ asset('css/pages/mitra-approval.css') }}?v={{ @filemtime(public_path('css/pages/mitra-approval.css')) }}">
@endisset
@endpush

@section('content')
@php
    // Approval mitra (preview frontend): terisi bila backend/preview mengirim $mitraApproval; kosong = perilaku lama.
    $apv = $mitraApproval ?? null;
    $locked = $apv && $apv['locked'] && Route::has('mitra.verifikasi.show');
    $pct = $completion['percent'];
    $missing = $completion['missing'];
    $menunggu = (int) ($pengajuanCounts['pending'] ?? 0);
    $pengajuanTotal = (int) $pengajuanCounts->sum();
    $statusPengajuan = [
        'pending' => ['Menunggu', 'tone-amber', 'fa-hourglass-half'],
        'approved' => ['Diterima', 'tone-green', 'fa-circle-check'],
        'revised' => ['Revisi', 'tone-orange', 'fa-pen'],
        'rejected' => ['Ditolak', 'tone-rose', 'fa-ban'],
    ];
    $statusAbsen = [
        'hadir' => ['Hadir', 'tone-green'],
        'izin' => ['Izin', 'tone-amber'],
        'sakit' => ['Sakit', 'tone-violet'],
        'alfa' => ['Alfa', 'tone-rose'],
    ];
@endphp

<div class="mdash idash py-7">
    <div class="mdash-in max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- ── AKSI + STATISTIK ── --}}
        <div class="mdash-sec" style="display:flex;flex-direction:column;gap:20px;">

            <div class="page-actions a1" style="margin:0;">
                @if ($pct < 100)
                    <a href="{{ route('industri.profile.create') }}" class="page-back"><i class="fas fa-user-edit"></i> Lengkapi Profil ({{ $pct }}%)</a>
                @endif
                @if ($locked)
                    <a href="{{ route('mitra.verifikasi.show') }}" class="page-back"><i class="fas fa-shield-halved"></i> Status Verifikasi</a>
                    <span class="page-btn" aria-disabled="true" title="Tersedia setelah akun disetujui admin" style="opacity:.5;cursor:not-allowed;"><i class="fas fa-lock"></i> Buat Lowongan</span>
                @else
                    <a href="{{ route('industri.lowongan.create') }}" class="page-btn"><i class="fas fa-plus"></i> Buat Lowongan</a>
                @endif
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-3 a2">
                <x-stat-card color="teal" icon="fa-user-graduate" :value="$interns->count()" label="Peserta Aktif"
                    hint="Sedang magang" :href="$locked ? null : route('industri.intern.index')" />
                <x-stat-card color="green" icon="fa-calendar-check" :value="$hadirHariIni" label="Hadir Hari Ini"
                    :hint="$interns->count() ? 'dari ' . $interns->count() . ' peserta' : 'Belum ada peserta'" :href="$locked ? null : route('industri.attendance.index')" />
                <x-stat-card color="amber" icon="fa-hourglass-half" :value="$menunggu" label="Pengajuan Menunggu"
                    hint="Perlu diterima/ditolak" :href="$locked ? null : route('industri.pengajuan.index', ['status' => 'pending'])" />
                <x-stat-card color="blue" icon="fa-briefcase" :value="$lowonganDibuka" label="Lowongan Dibuka"
                    :hint="'dari ' . $lowonganTotal . ' lowongan'" :href="$locked ? null : route('industri.lowongan.index')" />
                <x-stat-card color="purple" icon="fa-clipboard-check" :value="$lowonganPending" label="Menunggu Verifikasi"
                    hint="Lowongan diperiksa admin" :href="$locked ? null : route('industri.lowongan.index')" />
                <x-stat-card color="red" icon="fa-file-signature" :value="$laporanPending" label="Laporan Perlu Dinilai"
                    hint="Laporan akhir peserta" :href="$locked ? null : route('industri.report.index', ['status' => 'pending'])" />
            </div>
        </div>

        {{-- ── PENGAJUAN, PROFIL, LOWONGAN, ABSENSI ── --}}
        <div class="mdash-sec" data-dm-native style="display:flex;flex-direction:column;gap:20px;">

            <div class="m-cols">

                {{-- KIRI: pengajuan terbaru --}}
                <div class="m-card a3">
                    <div class="m-card__head">
                        <div class="m-ico tone-orange"><i class="fas fa-file-lines"></i></div>
                        <div>
                            <h2 class="m-title">Pengajuan Terbaru</h2>
                            <p class="m-sub">Pengajuan magang dari institusi ke lowongan Anda</p>
                        </div>
                        <span class="m-badge">{{ $pengajuanTotal }} pengajuan</span>
                    </div>
                    <div class="m-card__body" style="padding-left:0;padding-right:0;padding-bottom:0;">
                        @if ($pengajuanTerbaru->isEmpty())
                            <div class="m-empty">
                                <i class="fas fa-inbox"></i>
                                <p>Belum ada pengajuan.</p>
                                <p>Pengajuan muncul setelah institusi memilih lowongan Anda.</p>
                            </div>
                        @else
                            <div style="overflow-x:auto;">
                                <table class="m-table">
                                    <thead>
                                        <tr>
                                            <th>Institusi</th>
                                            <th class="idash-sm-hide">Peserta</th>
                                            <th>Status</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($pengajuanTerbaru as $p)
                                            @php [$sl, $st, $si] = $statusPengajuan[$p->status] ?? [ucfirst($p->status), 'tone-slate', 'fa-circle']; @endphp
                                            <tr class="att-tr">
                                                <td>
                                                    <p class="m-name">{{ $p->institusi->nama_institusi ?? '-' }}</p>
                                                    <p class="m-meta">{{ $p->created_at?->locale('id')->translatedFormat('d M Y') }}</p>
                                                    <p class="m-meta">{{ $p->lowongan->judul_lowongan ?? '-' }}<span class="idash-sm-only"> · {{ $p->details_count }} peserta</span></p>
                                                </td>
                                                <td class="idash-sm-hide"><span class="mini-pill tone-blue"><i class="fas fa-users"></i> {{ $p->details_count }}</span></td>
                                                <td><span class="s-badge {{ $st }}"><i class="fas {{ $si }}"></i> {{ $sl }}</span></td>
                                                <td class="text-right">
                                                    <a href="{{ route('industri.pengajuan.show', $p->id) }}" class="idash-go" title="Lihat pengajuan" aria-label="Lihat pengajuan"><i class="fas fa-chevron-right"></i></a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                        <div class="idash-foot">
                            <a href="{{ route('industri.pengajuan.index') }}">Semua pengajuan <i class="fas fa-arrow-right"></i></a>
                        </div>
                    </div>
                </div>

                {{-- KANAN: profil + lowongan --}}
                <div class="m-stack a4">

                    @if ($locked)
                        @include('mitra.verifikasi._card', ['approval' => $apv])
                    @endif

                    <div class="m-card">
                        <div class="m-card__head">
                            <div class="idash-logo">
                                @if (! empty($industri?->logo_industri))
                                    <img src="{{ asset('storage/' . $industri->logo_industri) }}" alt="">
                                @else
                                    <i class="fas fa-building"></i>
                                @endif
                            </div>
                            <div style="min-width:0;">
                                <h2 class="m-title idash-clip">{{ $industri->nama_industri ?? 'Profil perusahaan' }}</h2>
                                <p class="m-sub">{{ $industri->bidang_industri ?? 'Bidang usaha belum diisi' }}{{ ! empty($industri?->kota_kabupaten) ? ' · ' . $industri->kota_kabupaten : '' }}</p>
                            </div>
                        </div>
                        <div class="m-card__body">
                            <div class="idash-prog">
                                <div class="idash-prog__row">
                                    <span>Kelengkapan profil</span>
                                    <b>{{ $pct }}%</b>
                                </div>
                                <div class="idash-prog__track"><i style="width: {{ $pct }}%"></i></div>
                            </div>

                            @if ($missing)
                                <p class="idash-miss__lbl">Belum diisi</p>
                                <div class="idash-miss">
                                    @foreach ($missing as $m)
                                        <span>{{ $m }}</span>
                                    @endforeach
                                </div>
                                <a href="{{ route('industri.profile.create') }}" class="m-btn"><i class="fas fa-user-edit"></i> Lengkapi Profil</a>
                            @else
                                <dl class="idash-info">
                                    <div><dt>Email</dt><dd>{{ $industri->email_industri }}</dd></div>
                                    <div><dt>Telepon</dt><dd>{{ $industri->nomor_telepon_industri }}</dd></div>
                                    <div><dt>NIB</dt><dd>{{ $industri->nib }}</dd></div>
                                </dl>
                                <a href="{{ route('industri.profile.create') }}" class="m-btn idash-btn-soft"><i class="fas fa-pen"></i> Ubah Profil</a>
                            @endif
                        </div>
                    </div>

                    <div class="m-card">
                        <div class="m-card__head">
                            <div class="m-ico tone-violet"><i class="fas fa-briefcase"></i></div>
                            <div>
                                <h2 class="m-title">Lowongan Terbaru</h2>
                                <p class="m-sub">Status dan verifikasi admin</p>
                            </div>
                            <span class="m-badge">{{ $lowonganTotal }}</span>
                        </div>
                        <div class="m-card__body">
                            @forelse ($lowongans as $l)
                                @php
                                    $ver = ['disetujui' => ['Disetujui', 'tone-green'], 'pending' => ['Diperiksa', 'tone-amber'], 'ditolak' => ['Ditolak', 'tone-rose']][$l->status_verifikasi] ?? [ucfirst($l->status_verifikasi), 'tone-slate'];
                                @endphp
                                <a href="{{ route('industri.lowongan.show', $l->id) }}" class="idash-low">
                                    <div style="min-width:0;flex:1;">
                                        <p class="m-name">{{ $l->judul_lowongan }}</p>
                                        <p class="m-meta">
                                            {{ $l->status === 'dibuka' ? 'Dibuka' : 'Ditutup' }} · kuota {{ $l->kuota_peserta ?? '-' }} · {{ $l->pengajuans_count }} pengajuan
                                        </p>
                                    </div>
                                    <span class="s-badge {{ $ver[1] }}">{{ $ver[0] }}</span>
                                </a>
                            @empty
                                <div class="m-empty" style="padding:20px 10px;">
                                    <i class="fas fa-briefcase"></i>
                                    <p>Belum ada lowongan.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- ── ABSENSI HARI INI ── --}}
            <div class="m-card a5">
                <div class="m-card__head" style="padding-bottom:14px;">
                    <div class="m-ico tone-green"><i class="fas fa-calendar-check"></i></div>
                    <div>
                        <h2 class="m-title">Absensi Hari Ini</h2>
                        <p class="m-sub">Kehadiran peserta magang aktif di perusahaan Anda</p>
                    </div>
                    <span class="m-badge">{{ $hadirHariIni }} / {{ $interns->count() }} hadir</span>
                </div>
                @if ($interns->isEmpty())
                    <div class="m-empty">
                        <i class="fas fa-user-graduate"></i>
                        <p>Belum ada peserta magang aktif.</p>
                        <p>Peserta muncul setelah pengajuan institusi Anda terima.</p>
                    </div>
                @else
                    <div style="overflow-x:auto;">
                        <table class="m-table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th class="idash-sm-hide">Institusi</th>
                                    <th>Status</th>
                                    <th>Check In</th>
                                    <th class="idash-sm-hide">Check Out</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $sudahTutup = \App\Models\Attendance::kantorSudahTutup($interns);
                                    $hariIni = \App\Services\TimeService::now();
                                @endphp
                                @foreach ($interns as $intern)
                                    @php
                                        $att = $attendancesToday->get($intern->id);
                                        [$al, $at] = $att ? ($statusAbsen[$att->status] ?? [ucfirst($att->status), 'tone-slate']) : match (true) {
                                            \App\Services\HolidayService::isHoliday($hariIni, $intern->tenant_id) => ['Libur', 'tone-slate'],
                                            $intern->start_date?->toDateString() > $hariIni->toDateString() => ['Belum mulai', 'tone-slate'],
                                            $sudahTutup[(int) $intern->tenant_id] => ['Tidak Hadir', 'tone-rose'],
                                            default => ['Belum Absen', 'tone-amber'],
                                        };
                                        $nama = $intern->user->name ?? $intern->name;
                                    @endphp
                                    <tr class="att-tr {{ $att ? '' : 'idash-absent' }}">
                                        <td>
                                            <div class="m-who">
                                                <div class="avatar-sm">{{ strtoupper(mb_substr($nama, 0, 1)) }}</div>
                                                <span>{{ $nama }}</span>
                                            </div>
                                        </td>
                                        <td class="idash-sm-hide"><span class="idash-clip" style="color:var(--mut);">{{ $intern->institution }}</span></td>
                                        <td><span class="s-badge {{ $at }}">{{ $al }}</span></td>
                                        <td>@if ($att?->check_in)<span class="m-time">{{ \Carbon\Carbon::parse($att->check_in)->format('H:i') }}</span>@else<span class="m-dash">—</span>@endif</td>
                                        <td class="idash-sm-hide">@if ($att?->check_out)<span class="m-time">{{ \Carbon\Carbon::parse($att->check_out)->format('H:i') }}</span>@else<span class="m-dash">—</span>@endif</td>
                                        <td class="text-right">
                                            <a href="{{ route('industri.attendance.show', $intern->id) }}" class="idash-go" title="Riwayat absensi" aria-label="Riwayat absensi {{ $nama }}"><i class="fas fa-chevron-right"></i></a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

        </div>
    </div>
</div>
@endsection
