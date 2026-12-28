{{-- Pilihan kantor untuk super admin. Muncul di halaman yang mengikuti pilihan itu (middleware tenant-pusat atau KantorDilihat::diMenu). --}}
@php
    use App\Support\KantorDilihat;
    $kantorPilihan = auth()->user()?->isSuperAdmin() ? KantorDilihat::untukPil() : null;
@endphp
@if ($kantorPilihan !== null)
    <form method="POST" action="{{ route('admin.kantor-dilihat') }}" class="kantor-pil">
        @csrf
        <i class="fas fa-building" aria-hidden="true"></i>
        <select name="kantor" aria-label="Tampilkan data kantor" onchange="this.form.submit()">
            <option value="{{ KantorDilihat::SEMUA }}" @selected($kantorPilihan === KantorDilihat::SEMUA)>Semua kantor</option>
            @foreach (KantorDilihat::daftar() as $id => $nama)
                <option value="{{ $id }}" @selected($kantorPilihan === $id)>{{ $nama }}</option>
            @endforeach
        </select>
        <noscript><button type="submit">Tampilkan</button></noscript>
    </form>
@endif
