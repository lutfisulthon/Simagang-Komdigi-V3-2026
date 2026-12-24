{{-- Pilihan kantor untuk super admin. Hanya muncul di halaman yang datanya disaring per kantor (middleware tenant-pusat). --}}
@php
    use App\Support\KantorDilihat;
    $kantorPilihan = auth()->user()?->isSuperAdmin() ? KantorDilihat::diHalamanIni() : null;
@endphp
@if ($kantorPilihan !== null)
    @php $kantorHanyaLihat = KantorDilihat::hanyaLihat(); @endphp
    <form method="POST" action="{{ route('admin.kantor-dilihat') }}" class="kantor-bar {{ $kantorHanyaLihat ? 'kantor-bar--lihat' : '' }}">
        @csrf
        <label for="kantor-dilihat"><i class="fas fa-building" aria-hidden="true"></i> Data kantor</label>
        <select id="kantor-dilihat" name="kantor" onchange="this.form.submit()">
            <option value="{{ KantorDilihat::SEMUA }}" @selected($kantorPilihan === KantorDilihat::SEMUA)>Semua kantor</option>
            @foreach (KantorDilihat::daftar() as $id => $nama)
                <option value="{{ $id }}" @selected($kantorPilihan === $id)>{{ $nama }}</option>
            @endforeach
        </select>
        <noscript><button type="submit">Tampilkan</button></noscript>
        @if ($kantorHanyaLihat)
            <span class="kantor-bar__info"><i class="fas fa-eye" aria-hidden="true"></i> Hanya lihat. Pilih BBLSDM untuk mengubah data.</span>
            @if ($kantorPilihan === KantorDilihat::SEMUA && request()->routeIs('admin.hari-libur.*'))
                <span class="kantor-bar__info">Hari libur diatur per kantor. Yang tampil di bawah milik BBLSDM; pilih satu kantor untuk melihat miliknya.</span>
            @endif
        @endif
    </form>
    @if ($kantorHanyaLihat)
        {{-- Tombol tambah/ubah/hapus disembunyikan; server tetap menolaknya (KunciTenantPusat). --}}
        <style>
            main form[method="POST" i]:not(.kantor-bar),
            main a[href$="/create"], main a[href*="/create?"], main a[href$="/edit"], main a[href*="/surat-balasan/"],
            main button[onclick*="open-"][onclick*="-modal"] { display: none !important; }
        </style>
    @endif
@endif
