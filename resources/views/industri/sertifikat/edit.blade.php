@extends('layouts.app')

@section('title', 'Template Sertifikat')

@section('content')
@php($siap = $tenant->sertifikat_template && $tenant->sertifikat_ttd)
<div class="py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6 md:p-8">
            <h2 class="text-xl font-bold text-slate-900">Template Sertifikat Kantor</h2>
            <p class="text-sm text-slate-500 mt-2">
                Sertifikat peserta di {{ $tenant->nama_tenant }} dicetak memakai template dan tanda tangan di bawah ini.
                @unless ($siap)
                    <strong class="text-amber-600">Sertifikat belum bisa dicetak sampai keduanya diunggah.</strong>
                @endunless
            </p>

            <form method="POST" action="{{ route('industri.sertifikat.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
                @csrf
                @method('PUT')

                <div>
                    <label for="template" class="block text-sm font-bold text-slate-700 mb-2">Template (PDF, A4 mendatar, maksimal 5 MB)</label>
                    <input type="file" id="template" name="template" accept="application/pdf" @required(! $tenant->sertifikat_template)
                           class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm">
                    <p class="text-xs text-slate-500 mt-2">
                        {{ $tenant->sertifikat_template ? 'Sudah ada. Kosongkan bila tidak ingin mengganti.' : 'Halaman 1 untuk sertifikat, halaman 2 (boleh tidak ada) untuk nilai.' }}
                        Nama, tanggal, dan nilai diisi otomatis sesuai
                        <a href="{{ route('industri.sertifikat.panduan') }}" target="_blank" class="font-bold text-blue-600">panduan posisi teks</a>.
                    </p>
                    @error('template')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="ttd" class="block text-sm font-bold text-slate-700 mb-2">Tanda tangan (JPG atau PNG persegi, maksimal 2 MB)</label>
                    <input type="file" id="ttd" name="ttd" accept="image/jpeg,image/png" @required(! $tenant->sertifikat_ttd)
                           class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm">
                    @if ($tenant->sertifikat_ttd)
                        <p class="text-xs text-slate-500 mt-2">Sudah ada. Kosongkan bila tidak ingin mengganti.</p>
                    @endif
                    @error('ttd')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="flex flex-wrap gap-3">
                    <button type="submit" class="page-btn"><i class="fas fa-save"></i> Simpan</button>
                    @if ($siap)
                        <a href="{{ route('industri.sertifikat.pratinjau') }}" target="_blank" class="page-back"><i class="fas fa-eye"></i> Lihat Contoh Hasil</a>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
