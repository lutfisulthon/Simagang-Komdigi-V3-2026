{{-- Izin data peserta, dipakai form buat dan ubah pengajuan. Teks: config/persetujuan.php --}}
<div class="section-card p-5 sm:p-6 mt-6">
    <label class="flex items-start gap-3 cursor-pointer">
        <input type="checkbox" name="izin_data" value="1" required @checked(old('izin_data')) class="mt-1 flex-shrink-0">
        <span class="text-sm text-slate-900">{{ config('persetujuan.pengajuan') }} <span class="text-red-500">*</span></span>
    </label>
    @error('izin_data')
        <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
    @enderror
</div>
