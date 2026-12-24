@extends('layouts.app')

@section('title', 'Template Sertifikat')

@section('content')
@php($jenis = old('jenis', $tenant->sertifikat_jenis))
@php($siap = $tenant->sertifikatSiap())
<div class="py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-6 md:p-8">
            <h2 class="text-xl font-bold text-slate-900">Template Sertifikat Kantor</h2>
            <p class="text-sm text-slate-500 mt-2">
                Sertifikat peserta di {{ $tenant->nama_tenant }} dicetak memakai pengaturan di bawah ini.
                @unless ($siap)
                    <strong class="text-amber-600">Sertifikat belum bisa dicetak sampai semua isian wajib dilengkapi.</strong>
                @endunless
            </p>

            <form method="POST" action="{{ route('industri.sertifikat.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6" id="formSertifikat">
                @csrf
                @method('PUT')

                <fieldset>
                    <legend class="block text-sm font-bold text-slate-700 mb-2">Desain sertifikat</legend>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <label class="block rounded-2xl border border-slate-200 p-4 cursor-pointer">
                            <input type="radio" name="jenis" value="bawaan" @checked($jenis !== 'sendiri')>
                            <span class="text-sm font-bold text-slate-900">Pakai desain bawaan</span>
                            <span class="block text-xs text-slate-500 mt-2">Desain yang sama dengan BBLSDM. Logo, nama kantor, kota, dan penanda tangan diganti dengan milik kantor Anda.</span>
                        </label>
                        <label class="block rounded-2xl border border-slate-200 p-4 cursor-pointer">
                            <input type="radio" name="jenis" value="sendiri" @checked($jenis === 'sendiri')>
                            <span class="text-sm font-bold text-slate-900">Pakai desain sendiri</span>
                            <span class="block text-xs text-slate-500 mt-2">Unggah PDF rancangan kantor Anda.</span>
                        </label>
                    </div>
                    @error('jenis')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </fieldset>

                <div data-jenis="bawaan" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="nama_ttd" class="block text-sm font-bold text-slate-700 mb-2">Nama penanda tangan <span class="text-red-500">*</span></label>
                            <input type="text" id="nama_ttd" name="nama_ttd" maxlength="100" required value="{{ old('nama_ttd', $tenant->sertifikat_nama_ttd) }}"
                                   placeholder="Lengkap dengan gelar" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm">
                            @error('nama_ttd')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="jabatan_ttd" class="block text-sm font-bold text-slate-700 mb-2">Jabatan <span class="text-red-500">*</span></label>
                            <input type="text" id="jabatan_ttd" name="jabatan_ttd" maxlength="120" required value="{{ old('jabatan_ttd', $tenant->sertifikat_jabatan_ttd) }}"
                                   placeholder="Contoh: Kepala {{ $tenant->nama_tenant }}" class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm">
                            @error('jabatan_ttd')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <p class="text-xs text-slate-500">
                        Nama dan jabatan dicetak di bawah tanda tangan. Logo dan kota diambil dari
                        <a href="{{ route('industri.profile.create') }}" class="font-bold text-blue-600">profil kantor</a>.
                    </p>
                </div>

                <div data-jenis="sendiri">
                    <label for="template" class="block text-sm font-bold text-slate-700 mb-2">Template (PDF, A4 mendatar, maksimal 5 MB) <span class="text-red-500">*</span></label>
                    <input type="file" id="template" name="template" accept="application/pdf" @required(! $tenant->sertifikat_template)
                           class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm">
                    <p class="text-xs text-slate-500 mt-2">
                        {{ $tenant->sertifikat_template ? 'Sudah ada. Kosongkan bila tidak ingin mengganti.' : 'Halaman 1 untuk sertifikat, halaman 2 (boleh tidak ada) untuk nilai.' }}
                        Nama peserta, tanggal, dan nilai diisi otomatis sesuai
                        <a href="{{ route('industri.sertifikat.panduan') }}" target="_blank" class="font-bold text-blue-600">panduan posisi teks</a>.
                        Nama dan jabatan penanda tangan ditulis langsung di desain Anda, di bawah kotak tanda tangan.
                    </p>
                    @error('template')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="ttd" class="block text-sm font-bold text-slate-700 mb-2">Tanda tangan (JPG atau PNG, maksimal 2 MB) <span class="text-red-500">*</span></label>
                    <input type="file" id="ttd" name="ttd" accept="image/jpeg,image/png" @required(! $tenant->sertifikat_ttd)
                           class="w-full rounded-2xl border border-slate-200 px-4 py-3 text-sm">
                    <p class="text-xs text-slate-500 mt-2">
                        {{ $tenant->sertifikat_ttd ? 'Sudah ada. Kosongkan bila tidak ingin mengganti.' : 'Paling rapi memakai PNG berlatar transparan.' }}
                        <span data-jenis="sendiri">Untuk desain sendiri, gambarnya harus persegi.</span>
                    </p>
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

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('formSertifikat');
    const tampilkan = () => {
        const jenis = form.querySelector('input[name="jenis"]:checked').value;
        form.querySelectorAll('[data-jenis]').forEach((el) => {
            const aktif = el.dataset.jenis === jenis;
            el.style.display = aktif ? '' : 'none';
            // Isian yang tersembunyi tidak dikirim dan tidak menahan tombol Simpan.
            el.querySelectorAll('input').forEach((input) => { input.disabled = ! aktif; });
        });
    };
    form.querySelectorAll('input[name="jenis"]').forEach((el) => el.addEventListener('change', tampilkan));
    tampilkan();
});
</script>
@endpush
