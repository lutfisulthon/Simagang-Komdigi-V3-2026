@extends('mitra-publik.layout')

@section('title', 'Lowongan Magang')
@section('description', 'Daftar lowongan magang terbuka dari kantor dan industri mitra SIMAGANG.')

@php
    $pakaiFilter = request()->filled('search') || request()->filled('perusahaan') || request()->filled('divisi');
    $urut = request('sort', 'terbaru') === 'kuota' ? 'kuota' : 'terbaru';
@endphp

@section('content')
    <nav class="mp-crumb"><a href="{{ route('landing') }}">Beranda</a><i class="fas fa-chevron-right"></i><span>Lowongan</span></nav>

    <div class="mp-head">
        <div>
            <h1>Lowongan Magang</h1>
            <p>Lowongan yang sedang dibuka dari kantor dan industri mitra. Pilih lowongan untuk melihat profil kantornya.</p>
        </div>
        <div class="mp-tabs" role="tablist" aria-label="Urutkan">
            <a href="{{ request()->fullUrlWithQuery(['sort' => 'terbaru', 'page' => null]) }}" class="{{ $urut === 'terbaru' ? 'is-on' : '' }}"><i class="fas fa-clock"></i> Terbaru</a>
            <a href="{{ request()->fullUrlWithQuery(['sort' => 'kuota', 'page' => null]) }}" class="{{ $urut === 'kuota' ? 'is-on' : '' }}"><i class="fas fa-users"></i> Kuota terbanyak</a>
        </div>
    </div>

    <form method="GET" action="{{ route('daftar_lowongan') }}" class="mp-filter">
        @if (request('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}">@endif
        <label class="mp-search">
            <i class="fas fa-magnifying-glass"></i>
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari lowongan, posisi, atau divisi" aria-label="Cari lowongan">
        </label>
        <select name="perusahaan" aria-label="Perusahaan">
            <option value="">Semua perusahaan</option>
            @foreach ($perusahaans ?? [] as $p)
                <option value="{{ $p->id }}" @selected(request('perusahaan') == $p->id)>{{ $p->nama_industri }}</option>
            @endforeach
        </select>
        <select name="divisi" aria-label="Divisi">
            <option value="">Semua divisi</option>
            @foreach ($divisis ?? [] as $d)
                <option value="{{ $d }}" @selected(request('divisi') === $d)>{{ $d }}</option>
            @endforeach
        </select>
    </form>

    <p class="mp-count">
        @if ($lowongans->total() > 0)
            Menampilkan {{ $lowongans->firstItem() }}–{{ $lowongans->lastItem() }} dari {{ $lowongans->total() }} lowongan
        @else
            Tidak ada lowongan
        @endif
        @if ($pakaiFilter)
            · <a href="{{ route('daftar_lowongan') }}" class="mp-link">Hapus penyaring</a>
        @endif
    </p>

    <div class="mp-grid">
        @forelse ($lowongans as $l)
            @include('mitra-publik._card-lowongan', ['l' => $l])
        @empty
            <div class="mp-empty"><i class="fas fa-briefcase"></i>{{ $pakaiFilter ? 'Tidak ada lowongan yang cocok dengan penyaring.' : 'Belum ada lowongan yang dibuka.' }}</div>
        @endforelse
    </div>

    @if ($lowongans->hasPages())
        <x-pager :paginator="$lowongans" label="lowongan" class="mp-pager" />
    @endif

    <script defer src="{{ asset('js/live-filter.js') }}?v={{ @filemtime(public_path('js/live-filter.js')) }}"></script>
@endsection
