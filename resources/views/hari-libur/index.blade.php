@extends('layouts.app')

@section('title', 'Hari Libur Kantor')

@push('styles')
<style>
    .hl-aksi { display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 9px; font-size: 12px; font-weight: 700; white-space: nowrap; background: #eff6ff; color: #1d4ed8; }
    .hl-aksi:hover { background: #dbeafe; }
    .hl-aksi--hapus { background: #fee2e2; color: #b91c1c; }
    .hl-aksi--hapus:hover { background: #fecaca; }
    html[data-theme="dark"] .hl-aksi { background: rgba(59, 130, 246, .18); color: #93c5fd; }
    html[data-theme="dark"] .hl-aksi--hapus { background: rgba(239, 68, 68, .18); color: #fca5a5; }
</style>
@endpush

@section('content')
<div class="py-8">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6 md:p-8">
            <h2 class="text-xl font-bold text-slate-900">Tambah Hari Libur</h2>
            <p class="text-sm text-slate-500 mt-2">
                Berlaku untuk peserta di {{ $tenant->nama_tenant }}. Pada hari libur absensi ditutup dan peserta tidak dihitung Tidak Hadir.
                Bila tanggalnya sudah lewat, catatan Tidak Hadir pada tanggal itu ikut dihapus; data hadir, izin, dan sakit tetap ada.
            </p>

            <form method="POST" action="{{ route($rute . '.store') }}" class="mt-6 flex flex-wrap items-end gap-4">
                @csrf
                <x-kantor-tujuan style="flex: 1 0 100%; margin: 0;" />
                <div>
                    <label for="tanggal" class="block text-sm font-bold text-slate-700 mb-2">Tanggal</label>
                    <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal') }}" required
                           min="{{ min($pilihanTahun) }}-01-01" max="{{ max($pilihanTahun) }}-12-31"
                           class="rounded-2xl border border-slate-200 px-4 py-3 text-sm">
                </div>
                <div style="flex:1 1 240px;">
                    <label for="keterangan" class="block text-sm font-bold text-slate-700 mb-2">Keterangan</label>
                    <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan') }}" maxlength="150" required
                           placeholder="Contoh: Libur ulang tahun kantor"
                           class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm">
                </div>
                <button type="submit" class="page-btn"><i class="fas fa-plus"></i> Tandai Libur</button>
            </form>
        </div>

        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6 md:p-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h2 class="text-xl font-bold text-slate-900">Hari Libur {{ $tahun }}</h2>
                <nav class="flex gap-2" aria-label="Pilih tahun">
                    @foreach ($pilihanTahun as $t)
                        <a href="{{ route($rute . '.index', ['tahun' => $t] + $kantorTujuan) }}" @if ($t === $tahun) aria-current="page" @endif
                           class="{{ $t === $tahun ? 'page-btn' : 'page-back' }}">{{ $t }}</a>
                    @endforeach
                </nav>
            </div>
            <p class="text-sm text-slate-500 mt-2">
                Sabtu dan Minggu otomatis libur.
                @if ($adaResmi)
                    Libur nasional dan cuti bersama sudah terisi. Bila kantor Anda tetap masuk pada tanggal itu, pilih Jadikan Hari Kerja.
                @else
                    <strong class="text-amber-600">Daftar libur resmi {{ $tahun }} belum tersedia di aplikasi. Tandai sendiri tanggal liburnya.</strong>
                @endif
            </p>

            <div class="overflow-x-auto mt-6">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left text-slate-500 border-b border-slate-200">
                            <th class="py-3 pr-4">Tanggal</th>
                            <th class="py-3 pr-4">Keterangan</th>
                            <th class="py-3 pr-4">Status</th>
                            <th class="py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($daftar as $h)
                            @php
                                $tgl = $h['tanggal']->toDateString();
                                $label = $h['tanggal']->locale('id')->translatedFormat('l, d F Y');
                            @endphp
                            <tr class="border-b border-slate-100">
                                <td class="py-3 pr-4 whitespace-nowrap font-medium text-slate-900">{{ $label }}</td>
                                <td class="py-3 pr-4 text-slate-700">{{ $h['nama'] }}</td>
                                <td class="py-3 pr-4 whitespace-nowrap">
                                    @if ($h['masuk'])
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">Tetap masuk</span>
                                    @elseif ($h['resmi'])
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">Libur resmi</span>
                                    @else
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">Libur kantor</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right whitespace-nowrap">
                                    @if ($h['tanggal']->isWeekend())
                                        <span class="text-slate-400">Selalu libur (akhir pekan)</span>
                                    @elseif ($h['resmi'] && ! $h['masuk'])
                                        <form method="POST" action="{{ route($rute . '.masuk', $tgl) }}"
                                              data-confirm-title="Jadikan hari kerja?"
                                              data-confirm-message="Peserta wajib absensi, dan yang tidak absen akan ditandai Tidak Hadir."
                                              data-confirm-subject="{{ $label }} · {{ $h['nama'] }}"
                                              data-confirm-ok="Ya, jadikan hari kerja">
                                            @csrf
                                            @foreach ($kantorTujuan as $nama => $nilai)<input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">@endforeach
                                            @method('PUT')
                                            <button type="submit" class="hl-aksi"><i class="fas fa-briefcase" aria-hidden="true"></i> Jadikan Hari Kerja</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route($rute . '.destroy', $tgl) }}"
                                              data-confirm-title="{{ $h['masuk'] ? 'Jadikan libur lagi?' : 'Hapus hari libur ini?' }}"
                                              data-confirm-message="{{ $h['masuk'] ? 'Absensi ditutup dan catatan Tidak Hadir pada tanggal ini dihapus.' : 'Tanggal ini kembali menjadi hari kerja dan peserta wajib absensi.' }}"
                                              data-confirm-subject="{{ $label }} · {{ $h['nama'] }}"
                                              data-confirm-ok="{{ $h['masuk'] ? 'Ya, jadikan libur' : 'Ya, hapus' }}">
                                            @csrf
                                            @foreach ($kantorTujuan as $nama => $nilai)<input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">@endforeach
                                            @method('DELETE')
                                            <button type="submit" class="hl-aksi {{ $h['masuk'] ? '' : 'hl-aksi--hapus' }}">
                                                <i class="fas {{ $h['masuk'] ? 'fa-calendar-xmark' : 'fa-trash' }}" aria-hidden="true"></i> {{ $h['masuk'] ? 'Jadikan Libur' : 'Hapus Libur' }}
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-8 text-center text-slate-500">Belum ada hari libur yang ditandai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
