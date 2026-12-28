@extends('layouts.app')

@section('title', 'Surat Balasan')

@section('content')
@php($siap = $tenant->suratBalasanSiap())
<div class="py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6 md:p-8">
            <h2 class="text-xl font-bold text-slate-900">Surat Balasan Kantor</h2>
            <p class="text-sm text-slate-500 mt-2">
                Surat ini bisa diunduh kampus atau sekolah setelah pengajuan magangnya Anda setujui.
                @unless ($siap)
                    <strong class="text-amber-600">Surat belum bisa dibuat sampai semua isian wajib dilengkapi.</strong>
                @endunless
            </p>

            <form method="POST" action="{{ route('industri.surat-balasan.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
                @csrf
                @method('PUT')

                <div>
                    <p class="block text-sm font-bold text-slate-700 mb-2">Kop surat</p>
                    <div class="rounded-2xl border border-slate-200 p-4 text-sm text-slate-700">
                        <strong class="block text-slate-900">{{ $tenant->nama_tenant }}</strong>
                        {{ implode(', ', array_filter([$tenant->alamat, $tenant->kota_kabupaten])) ?: 'Alamat belum diisi' }}<br>
                        {{ implode(' | ', array_filter([$tenant->nomor_telepon, $tenant->email])) ?: 'Kontak belum diisi' }}
                    </div>
                    <p class="text-xs text-slate-500 mt-2">
                        Logo, alamat, dan kontak diambil dari
                        <a href="{{ route('industri.profile.create') }}" class="font-bold text-blue-600">profil kantor</a>.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="nama_ttd" class="block text-sm font-bold text-slate-700 mb-2">Nama penanda tangan <span class="text-red-500">*</span></label>
                        <input type="text" id="nama_ttd" name="nama_ttd" maxlength="100" required value="{{ old('nama_ttd', $tenant->surat_nama_ttd ?? $tenant->sertifikat_nama_ttd) }}"
                               placeholder="Lengkap dengan gelar" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm">
                        @error('nama_ttd')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="jabatan_ttd" class="block text-sm font-bold text-slate-700 mb-2">Jabatan <span class="text-red-500">*</span></label>
                        <input type="text" id="jabatan_ttd" name="jabatan_ttd" maxlength="120" required value="{{ old('jabatan_ttd', $tenant->surat_jabatan_ttd ?? $tenant->sertifikat_jabatan_ttd) }}"
                               placeholder="Contoh: Kepala {{ $tenant->nama_tenant }}" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm">
                        @error('jabatan_ttd')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="ttd" class="block text-sm font-bold text-slate-700 mb-2">Tanda tangan (JPG atau PNG, maksimal 2 MB) <span class="text-red-500">*</span></label>
                    <input type="file" id="ttd" name="ttd" accept="image/jpeg,image/png" @required(! $tenant->surat_ttd)
                           class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm">
                    <p class="text-xs text-slate-500 mt-2">
                        {{ $tenant->surat_ttd ? 'Sudah ada. Kosongkan bila tidak ingin mengganti.' : 'Paling rapi memakai PNG berlatar transparan. Boleh sudah termasuk stempel.' }}
                    </p>
                    @error('ttd')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="page-btn"><i class="fas fa-save"></i> Simpan</button>
                    @if ($siap)
                        <a href="{{ route('industri.surat-balasan.pratinjau') }}" target="_blank" class="page-back"><i class="fas fa-eye"></i> Lihat Contoh Surat</a>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
