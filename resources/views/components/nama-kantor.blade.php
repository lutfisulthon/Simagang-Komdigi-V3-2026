{{-- Nama kantor pemilik data; hanya tampil saat super admin memilih "Semua kantor". --}}
@props(['id'])
@if (\App\Support\KantorDilihat::semua())
    <div class="nama-kantor"><i class="fas fa-building" aria-hidden="true"></i> {{ \App\Support\KantorDilihat::nama($id) }}</div>
@endif
