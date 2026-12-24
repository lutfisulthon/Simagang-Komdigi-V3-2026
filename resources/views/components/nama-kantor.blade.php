{{-- Nama kantor pemilik data; hanya tampil saat super admin memilih "Semua kantor". --}}
@props(['id'])
@if (\App\Support\KantorDilihat::semua())
    @once
        @php view()->share('namaKantor', \App\Models\Tenant::pluck('nama_tenant', 'id')); @endphp
    @endonce
    <div class="nama-kantor"><i class="fas fa-building" aria-hidden="true"></i> {{ view()->shared('namaKantor')[$id] ?? 'Tanpa kantor' }}</div>
@endif
