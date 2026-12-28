{{--
    Nama kantor pemilik data; hanya tampil saat super admin memilih "Semua kantor".
    Data kantor lain ditandai data-kantor-lain supaya tombol ubah/hapusnya disembunyikan (app-shell.css);
    server tetap menolaknya lewat KunciTenantPusat.
    tanda="baris" | "halaman": hanya penanda, tanpa menampilkan nama.
--}}
@props(['id', 'tanda' => null])
@if (\App\Support\KantorDilihat::semua())
    @php $lain = \App\Support\KantorDilihat::milikKantorLain($id); @endphp
    @if ($tanda)
        @if ($lain)<span hidden data-kantor-lain="{{ $tanda }}"></span>@endif
    @else
        @once
            @php view()->share('namaKantor', \App\Models\Tenant::pluck('nama_tenant', 'id')); @endphp
        @endonce
        <div class="nama-kantor" @if ($lain) data-kantor-lain="baris" @endif><i class="fas fa-building" aria-hidden="true"></i> {{ view()->shared('namaKantor')[$id] ?? 'Tanpa kantor' }}</div>
    @endif
@endif
