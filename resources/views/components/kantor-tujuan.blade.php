{{-- Pilihan kantor di formulir tambah data, hanya untuk super admin yang sedang di "Semua kantor".
     Mengganti kantor memuat ulang halaman karena isi formulir (tim, mentor, calon) mengikuti kantornya. --}}
@if (\App\Support\KantorDilihat::perluTujuan())
    @php $tujuan = \App\Support\KantorDilihat::tujuan(request()); @endphp
    <div {{ $attributes->class('kantor-tujuan') }}>
        <label for="kantor_tujuan"><i class="fas fa-building" aria-hidden="true"></i> Untuk kantor</label>
        <select name="kantor_tujuan" id="kantor_tujuan"
                onchange="const u = new URL(location.href); u.searchParams.set('kantor_tujuan', this.value); location.href = u">
            @foreach (\App\Support\KantorDilihat::daftar() as $id => $nama)
                <option value="{{ $id }}" @selected($tujuan === $id)>{{ $nama }}</option>
            @endforeach
        </select>
        <p>Pilih kantornya dulu. Isian di bawah menyesuaikan kantor ini.</p>
    </div>
@endif
