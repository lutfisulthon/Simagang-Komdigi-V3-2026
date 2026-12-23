@extends('layouts.app')

@section('title', 'Verifikasi Mitra')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/mentor-dashboard.css') }}?v={{ @filemtime(public_path('css/pages/mentor-dashboard.css')) }}">
<link rel="stylesheet" href="{{ asset('css/pages/industri-dashboard.css') }}?v={{ @filemtime(public_path('css/pages/industri-dashboard.css')) }}">
<link rel="stylesheet" href="{{ asset('css/pages/mitra-approval.css') }}?v={{ @filemtime(public_path('css/pages/mitra-approval.css')) }}">
@endpush

@section('content')
@php
    /** Kontrak: docs/approval-mitra/kontrak-frontend.md §3 */
    $badge = [
        'menunggu' => ['Menunggu', 'tone-amber', 'fa-hourglass-half'],
        'disetujui' => ['Disetujui', 'tone-green', 'fa-circle-check'],
        'ditolak' => ['Ditolak', 'tone-rose', 'fa-circle-xmark'],
        'draf' => ['Belum diajukan', 'tone-slate', 'fa-pen-to-square'],
    ];
    $tabs = ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'draf' => 'Belum diajukan', 'semua' => 'Semua'];
    $url = fn (array $over) => route('admin.verifikasi-mitra.index', array_filter(array_merge(['status' => $status, 'jenis' => $jenis, 'q' => $q], $over)));
    $ago = fn ($iso) => $iso ? \Illuminate\Support\Carbon::parse($iso)->locale('id')->diffForHumans() : '-';
    $date = fn ($iso) => $iso ? \Illuminate\Support\Carbon::parse($iso)->locale('id')->translatedFormat('j M Y') : '-';
@endphp

<div class="mdash apv py-7">
    <div class="mdash-in max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <div class="mdash-sec" style="display:flex;flex-direction:column;gap:20px;">
            <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 a1">
                <x-stat-card color="amber" icon="fa-hourglass-half" :value="$counts['menunggu']" label="Menunggu" hint="Perlu ditinjau" :href="$url(['status' => 'menunggu', 'page' => null])" />
                <x-stat-card color="green" icon="fa-circle-check" :value="$counts['disetujui']" label="Disetujui" hint="Akun aktif" :href="$url(['status' => 'disetujui', 'page' => null])" />
                <x-stat-card color="red" icon="fa-circle-xmark" :value="$counts['ditolak']" label="Ditolak" hint="Bisa ajukan ulang" :href="$url(['status' => 'ditolak', 'page' => null])" />
                <x-stat-card color="blue" icon="fa-handshake" :value="$counts['semua']" label="Total Pengajuan" hint="Industri & pendidikan" :href="$url(['status' => 'semua', 'page' => null])" />
            </div>
        </div>

        <div class="mdash-sec" data-dm-native style="display:flex;flex-direction:column;gap:20px;">
            <div class="m-card a2">
                <div class="m-card__head" style="padding-bottom:16px;border-bottom:1px solid var(--line);">
                    <div class="m-ico tone-blue"><i class="fas fa-user-check"></i></div>
                    <div>
                        <h2 class="m-title">Pengajuan akun mitra</h2>
                        <p class="m-sub">Industri dan kampus/sekolah yang mendaftar ke SIMAGANG</p>
                    </div>
                    <div class="table-actions">
                        @if (Route::has('admin.verifikasi-mitra.reset'))
                            <form method="POST" action="{{ route('admin.verifikasi-mitra.reset') }}" onsubmit="return confirm('Kembalikan semua data contoh verifikasi mitra ke awal?')">
                                @csrf
                                <button type="submit" class="page-back" style="padding:7px 12px;font-size:12px;" title="Hanya ada di preview lokal"><i class="fas fa-rotate-left"></i> Reset data contoh</button>
                            </form>
                        @endif
                        <span class="page-chip"><i class="fas fa-list"></i> {{ $rows->total() }} data</span>
                    </div>
                </div>

                <div class="apv-tools">
                    <nav class="apv-tabs" aria-label="Filter status">
                        @foreach ($tabs as $k => $v)
                            <a href="{{ $url(['status' => $k, 'page' => null]) }}" class="{{ $status === $k ? 'is-on' : '' }}" @if ($status === $k) aria-current="page" @endif>
                                {{ $v }} <b>{{ $counts[$k] }}</b>
                            </a>
                        @endforeach
                    </nav>
                    <form method="GET" action="{{ route('admin.verifikasi-mitra.index') }}">
                        <input type="hidden" name="status" value="{{ $status }}">
                        <select name="jenis" class="apv-input" onchange="this.form.submit()" aria-label="Jenis mitra">
                            <option value="">Semua jenis</option>
                            <option value="industri" @selected($jenis === 'industri')>Industri</option>
                            <option value="institusi" @selected($jenis === 'institusi')>Pendidikan</option>
                        </select>
                        <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama atau email…" class="apv-input apv-input--search" aria-label="Cari mitra">
                    </form>
                </div>

                <div style="overflow-x:auto;">
                    <table class="m-table">
                        <thead>
                            <tr>
                                <th>Mitra</th>
                                <th class="idash-sm-hide">Penanggung jawab</th>
                                <th>{{ $status === 'menunggu' ? 'Diajukan' : 'Status' }}</th>
                                <th class="idash-sm-hide">Kelengkapan</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $r)
                                @php [$bl, $bt, $bi] = $badge[$r['status']] ?? [ucfirst($r['status']), 'tone-slate', 'fa-circle']; @endphp
                                <tr class="att-tr">
                                    <td>
                                        <div class="apv-org">
                                            <span class="apv-logo {{ $r['jenis'] === 'industri' ? 'tone-violet' : 'tone-blue' }}">
                                                @if (! empty($r['logo']))<img src="{{ $r['logo'] }}" alt="">@else<i class="fas {{ $r['jenis'] === 'industri' ? 'fa-building' : 'fa-school' }}"></i>@endif
                                            </span>
                                            <div style="min-width:0;">
                                                <p class="m-name">{{ $r['nama'] }}@if ($r['is_live'])<span class="apv-live" title="Akun asli di database lokal">AKUN UJI</span>@endif</p>
                                                <p class="m-meta">{{ $r['jenis'] === 'industri' ? 'Industri' : 'Pendidikan' }}{{ ! empty($r['kota']) ? ' · ' . $r['kota'] : '' }}</p>
                                                <p class="m-meta idash-sm-only">{{ $r['pic'][1] }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="idash-sm-hide">
                                        <p class="m-name" style="font-weight:600;">{{ $r['pic'][0] }}</p>
                                        <p class="m-meta">{{ $r['pic'][1] }}</p>
                                    </td>
                                    <td>
                                        @if ($status === 'menunggu')
                                            <p class="m-name idash-sm-hide" style="font-weight:600;">{{ $date($r['submitted_at'] ?? null) }}</p>
                                            <p class="apv-wait {{ ($r['late'] ?? false) ? 'is-late' : '' }}">@if ($r['late'] ?? false)<i class="fas fa-triangle-exclamation"></i> @endif{{ $ago($r['submitted_at'] ?? null) }}</p>
                                        @else
                                            <span class="s-badge {{ $bt }}"><i class="fas {{ $bi }}"></i> {{ $bl }}</span>
                                            <p class="m-meta" style="margin-top:4px;">{{ $r['status'] === 'draf' ? 'Akun dibuat ' : '' }}{{ $date($r['reviewed_at'] ?? $r['submitted_at'] ?? ($r['history'][0]['at'] ?? null)) }}</p>
                                        @endif
                                    </td>
                                    <td class="idash-sm-hide">
                                        <span class="apv-pct" style="--p: {{ $r['completion']['percent'] }}%;"><i></i> {{ $r['completion']['percent'] }}%</span>
                                    </td>
                                    <td class="text-right">
                                        <a href="{{ route('admin.verifikasi-mitra.show', $r['key']) }}" class="apv-review {{ $r['status'] === 'menunggu' ? 'apv-review--go' : '' }}">
                                            {{ $r['status'] === 'menunggu' ? 'Tinjau' : 'Detail' }} <i class="fas fa-chevron-right"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <div class="m-empty">
                                            <i class="fas {{ $status === 'menunggu' ? 'fa-circle-check' : 'fa-inbox' }}"></i>
                                            <p>{{ $q === '' && ! $jenis ? ['menunggu' => 'Tidak ada pengajuan yang menunggu.', 'draf' => 'Semua akun sudah mengajukan verifikasi.'][$status] ?? 'Belum ada data di tab ini.' : 'Tidak ada data yang cocok.' }}</p>
                                            <p>{{ $status === 'menunggu' && $q === '' && ! $jenis ? 'Pengajuan baru akan muncul di sini dan di lonceng notifikasi.' : 'Coba ubah filter atau kata kunci.' }}</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <x-pager :paginator="$rows" label="pengajuan" />
            </div>
        </div>
    </div>
</div>
@endsection
