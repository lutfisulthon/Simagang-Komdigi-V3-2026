@props(['pengajuan'])

{{-- Isian catatan di form status pengajuan (admin dan industri): catatan revisi, atau alasan penolakan yang wajib diisi.
     Harus ditaruh sebelum script penyimpan form, supaya alasan yang kosong dicegat lebih dulu. --}}
<div class="mb-6" id="admin-note-block" style="display: none;">
    <label for="admin_note" id="admin-note-label" class="block text-sm font-semibold text-gray-700 mb-2">Catatan Revisi</label>
    <textarea name="admin_note" id="admin_note" rows="4" maxlength="2000" aria-describedby="admin-note-error admin-note-hint"
        class="w-full px-4 py-3 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">{{ old('admin_note', $pengajuan->admin_note) }}</textarea>
    <p id="admin-note-error" role="alert" class="hidden mt-2 text-sm text-red-600"></p>
    <p id="admin-note-hint" class="mt-2 text-xs text-gray-500"></p>
</div>

<script>
    (function() {
        const statusEl = document.getElementById('status');
        const blok = document.getElementById('admin-note-block');
        const isian = document.getElementById('admin_note');
        const pesanError = document.getElementById('admin-note-error');
        const teks = {
            revised: ['Catatan Revisi', 'Tuliskan apa saja yang perlu direvisi oleh institusi/peserta magang.'],
            rejected: ['Alasan Penolakan', 'Wajib diisi. Alasan ini dikirim ke kampus atau sekolah yang mengajukan.'],
        };
        // Catatan revisi dan alasan penolakan disimpan terpisah, supaya yang satu tidak terkirim sebagai yang lain.
        const isi = { [@json($pengajuan->status)]: isian.value };
        let sebelumnya = @json($pengajuan->status);

        function error(pesan) {
            pesanError.textContent = pesan;
            pesanError.classList.toggle('hidden', !pesan);
            isian.style.borderColor = pesan ? '#dc2626' : '';
            isian.setAttribute('aria-invalid', pesan ? 'true' : 'false');
        }

        function tampilkan() {
            const status = statusEl.value;
            isi[sebelumnya] = isian.value;
            sebelumnya = status;
            isian.value = isi[status] || '';
            // Status yang sudah final tidak bisa diubah; catatannya tampil di kartu Status Pengajuan.
            blok.style.display = teks[status] && !statusEl.disabled ? 'block' : 'none';
            if (teks[status]) {
                document.getElementById('admin-note-label').textContent = teks[status][0];
                document.getElementById('admin-note-hint').textContent = teks[status][1];
            }
            error('');
        }

        statusEl.addEventListener('change', tampilkan);
        isian.addEventListener('input', () => error(''));
        statusEl.form.addEventListener('submit', function(event) {
            if (statusEl.value === 'rejected' && !isian.value.trim()) {
                event.preventDefault();
                event.stopImmediatePropagation();
                error('Isi alasan penolakan.');
                isian.focus();
            }
        });
        tampilkan();
    })();
</script>
