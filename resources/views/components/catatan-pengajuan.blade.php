@props(['pengajuan'])

{{-- Catatan kantor untuk kampus: apa yang perlu direvisi, atau alasan pengajuan ditolak. --}}
@if ($pengajuan->admin_note && $pengajuan->status === 'revised')
    <div class="mt-4 rounded-xl border border-orange-200 bg-orange-50 p-4">
        <h4 class="text-sm font-semibold text-orange-800 mb-2">📝 Catatan Revisi</h4>
        <p class="text-sm text-orange-700 whitespace-pre-wrap">{{ $pengajuan->admin_note }}</p>
    </div>
@elseif ($pengajuan->admin_note && $pengajuan->status === 'rejected')
    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-4">
        <h4 class="text-sm font-semibold text-red-800 mb-2">Alasan Penolakan</h4>
        <p class="text-sm text-red-700 whitespace-pre-wrap">{{ $pengajuan->admin_note }}</p>
    </div>
@endif
