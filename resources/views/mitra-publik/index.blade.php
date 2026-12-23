@extends('mitra-publik.layout')

@section('title', 'Mitra SIMAGANG')

@section('content')
    <nav class="mp-crumb"><a href="{{ route('landing') }}">Beranda</a><i class="fas fa-chevron-right"></i><span>Mitra</span></nav>

    <div class="mp-head">
        <div>
            <h1>Mitra SIMAGANG</h1>
            <p>Kantor dan industri penyelenggara magang beserta lowongannya, serta institusi pendidikan yang telah bergabung.</p>
        </div>
        <div class="mp-tabs" role="tablist">
            <a href="{{ route('mitra.index') }}" class="{{ $tab === 'industri' ? 'is-on' : '' }}"><i class="fas fa-building"></i> Kantor dan Industri <span>{{ $ringkasan['industri'] }}</span></a>
            <a href="{{ route('mitra.index', ['tab' => 'pendidikan']) }}" class="{{ $tab === 'pendidikan' ? 'is-on' : '' }}"><i class="fas fa-graduation-cap"></i> Pendidikan <span>{{ $ringkasan['pendidikan'] }}</span></a>
        </div>
    </div>

    @if ($tab === 'industri')
        <form method="GET" action="{{ route('mitra.index') }}" class="mp-filter">
            <label class="mp-search">
                <i class="fas fa-magnifying-glass"></i>
                <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama kantor, bidang, atau kota" aria-label="Cari mitra">
            </label>
            <select name="bidang" aria-label="Bidang" onchange="this.form.submit()">
                <option value="">Semua bidang</option>
                @foreach ($opsiBidang as $o)<option value="{{ $o }}" @selected($bidang === $o)>{{ $o }}</option>@endforeach
            </select>
            <select name="kota" aria-label="Kota" onchange="this.form.submit()">
                <option value="">Semua kota</option>
                @foreach ($opsiKota as $o)<option value="{{ $o }}" @selected($kota === $o)>{{ $o }}</option>@endforeach
            </select>
        </form>

        <p class="mp-count">
            Menampilkan {{ $industri->count() }} mitra
            @if ($q !== '' || $bidang !== '' || $kota !== '')
                · <a href="{{ route('mitra.index') }}" class="mp-link">Hapus penyaring</a>
            @endif
        </p>

        <div class="mp-grid">
            @forelse ($industri as $m)
                @include('mitra-publik._card', ['m' => $m])
            @empty
                <div class="mp-empty"><i class="fas fa-magnifying-glass"></i>Tidak ada mitra yang cocok dengan pencarian.</div>
            @endforelse
        </div>
    @else
        <p class="mp-count">{{ $logo->count() }} institusi pendidikan telah bergabung dan mengirim peserta magang.</p>
        <div class="mp-logos">
            @forelse ($logo as $src)
                <div class="mp-logos__item"><img src="{{ $src }}" alt="Logo institusi pendidikan mitra" loading="lazy"></div>
            @empty
                <div class="mp-empty"><i class="fas fa-graduation-cap"></i>Belum ada logo institusi pendidikan.</div>
            @endforelse
        </div>
    @endif

    <div class="mp-join">
        <p><b>Kantor atau institusimu ingin bergabung?</b>Ajukan akun mitra. Setelah diverifikasi admin, kantormu tampil di halaman mitra ini.</p>
        <div class="mp-join__act">
            <a href="{{ route('industri.create') }}" class="mp-btn mp-btn--pri"><i class="fas fa-building"></i> Ajukan akun industri</a>
            <a href="{{ route('institusi.create') }}" class="mp-btn mp-btn--sec"><i class="fas fa-graduation-cap"></i> Ajukan akun pendidikan</a>
        </div>
    </div>
@endsection
