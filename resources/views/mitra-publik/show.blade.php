@extends('mitra-publik.layout')

@section('title', $industri->nama_industri)
@section('description', \Illuminate\Support\Str::limit($industri->deskripsi_industri ?: ($industri->nama_industri . ' adalah mitra penyelenggara magang di SIMAGANG.'), 155))

@php
    $logo = \App\Support\MitraPublik::logo($industri);
    $kuota = $dibuka->sum('kuota_peserta');
@endphp

@section('content')
    <nav class="mp-crumb">
        <a href="{{ route('landing') }}">Beranda</a><i class="fas fa-chevron-right"></i>
        <a href="{{ route('mitra.index') }}">Mitra</a><i class="fas fa-chevron-right"></i>
        <span>{{ $industri->nama_industri }}</span>
    </nav>

    <section class="mp-prof">
        @if ($logo)
            <span class="mp-logo"><img src="{{ $logo }}" alt="Logo {{ $industri->nama_industri }}"></span>
        @else
            <span class="mp-logo mp-logo--ini" aria-hidden="true">{{ \App\Support\MitraPublik::inisial($industri->nama_industri) }}</span>
        @endif
        <div class="mp-prof__main">
            <h1>{{ $industri->nama_industri }}</h1>
            <p>{{ $industri->bidang_industri ?: 'Mitra penyelenggara magang' }}</p>
            <div class="mp-chips">
                @if ($industri->status === 'disetujui')<span class="mp-chip mp-chip--ok"><i class="fas fa-circle-check"></i> Mitra terverifikasi</span>@endif
                @if ($industri->kota_kabupaten)<span class="mp-chip"><i class="fas fa-location-dot"></i> {{ $industri->kota_kabupaten }}</span>@endif
                @if ($industri->jenis_lembaga)<span class="mp-chip"><i class="fas fa-building"></i> {{ \App\Support\MitraPublik::JENIS[$industri->jenis_lembaga] ?? ucfirst($industri->jenis_lembaga) }}</span>@endif
            </div>
        </div>
        <div class="mp-prof__act">
            <a href="{{ route('mitra.index') }}" class="mp-btn mp-btn--sec"><i class="fas fa-arrow-left"></i> Kembali</a>
            @if ($dibuka->isNotEmpty())
                <a href="#lowongan" class="mp-btn mp-btn--pri"><i class="fas fa-briefcase"></i> Lihat lowongan</a>
            @endif
        </div>
    </section>

    <div class="mp-cols">
        <div>
            <section class="mp-box">
                <h2><i class="fas fa-circle-info"></i> Tentang</h2>
                @if ($industri->deskripsi_industri)
                    <p class="mp-text">{{ $industri->deskripsi_industri }}</p>
                @else
                    <p class="mp-muted">Kantor ini belum menulis deskripsi.</p>
                @endif
            </section>

            <section class="mp-box" id="lowongan">
                <h2><i class="fas fa-briefcase"></i> Lowongan magang <small>{{ $dibuka->count() }} dibuka</small></h2>
                @if ($lowongan->isEmpty())
                    <p class="mp-muted">Belum ada lowongan yang dipublikasikan.</p>
                @else
                    <div class="mp-jobs">
                        @foreach ($lowongan as $l)
                            @php $buka = $l->status === 'dibuka'; @endphp
                            <article class="mp-job {{ $buka ? '' : 'is-closed' }}">
                                <div class="mp-job__main">
                                    <h3>{{ $l->judul_lowongan ?: $l->posisi_magang }}</h3>
                                    <div class="mp-chips">
                                        @if ($l->posisi_magang)<span class="mp-chip"><i class="fas fa-user-tie"></i> {{ $l->posisi_magang }}</span>@endif
                                        @if ($l->divisi)<span class="mp-chip"><i class="fas fa-layer-group"></i> {{ $l->divisi }}</span>@endif
                                        @if ($l->durasi_magang)<span class="mp-chip"><i class="fas fa-clock"></i> {{ is_numeric($l->durasi_magang) ? $l->durasi_magang . ' bulan' : $l->durasi_magang }}</span>@endif
                                        <span class="mp-chip"><i class="fas fa-users"></i> {{ $l->kuota_peserta ?? 0 }} peserta</span>
                                    </div>
                                </div>
                                <span class="mp-tag {{ $buka ? 'mp-tag--open' : 'mp-tag--closed' }}">{{ $buka ? 'Dibuka' : 'Ditutup' }}</span>
                            </article>
                        @endforeach
                    </div>
                    <div class="mp-note">
                        <i class="fas fa-circle-info"></i>
                        <span>Pengajuan magang dilakukan oleh institusi pendidikan (kampus atau sekolah) lewat akun SIMAGANG-nya. Belum punya akun? <a href="{{ route('institusi.create') }}" class="mp-link">Ajukan akun pendidikan</a></span>
                    </div>
                @endif
            </section>
        </div>

        <aside>
            <section class="mp-box">
                <h2><i class="fas fa-chart-simple"></i> Ringkasan</h2>
                <div class="mp-nums">
                    <div class="mp-num"><b>{{ $dibuka->count() }}</b><span>Lowongan dibuka</span></div>
                    <div class="mp-num"><b>{{ $kuota }}</b><span>Kuota peserta</span></div>
                </div>
            </section>

            <section class="mp-box">
                <h2><i class="fas fa-building"></i> Informasi kantor</h2>
                <ul class="mp-info">
                    <li><i class="fas fa-location-dot"></i><span><small>Alamat</small>{{ $industri->alamat_industri ?: '-' }}{{ $industri->kota_kabupaten ? ', ' . $industri->kota_kabupaten : '' }}</span></li>
                    @if ($industri->email_industri)
                        <li><i class="fas fa-envelope"></i><span><small>Surel</small>{{ $industri->email_industri }}</span></li>
                    @endif
                    <li><i class="fas fa-calendar"></i><span><small>Bergabung</small>{{ $industri->created_at ? $industri->created_at->locale('id')->translatedFormat('F Y') : '-' }}</span></li>
                </ul>
            </section>

            @if ($lainnya->isNotEmpty())
                <section class="mp-box">
                    <h2><i class="fas fa-handshake"></i> Mitra lainnya</h2>
                    @foreach ($lainnya as $m)
                        @php $lg = \App\Support\MitraPublik::logo($m); @endphp
                        <a href="{{ \App\Support\MitraPublik::url($m) }}" class="mp-mini">
                            @if ($lg)
                                <span class="mp-logo"><img src="{{ $lg }}" alt="" loading="lazy"></span>
                            @else
                                <span class="mp-logo mp-logo--ini" aria-hidden="true">{{ \App\Support\MitraPublik::inisial($m->nama_industri) }}</span>
                            @endif
                            <span style="min-width:0"><b>{{ $m->nama_industri }}</b><span>{{ $m->lowongan_dibuka }} lowongan dibuka</span></span>
                        </a>
                    @endforeach
                    <a href="{{ route('mitra.index') }}" class="mp-link" style="margin-top:.5rem">Lihat semua mitra <i class="fas fa-arrow-right"></i></a>
                </section>
            @endif
        </aside>
    </div>
@endsection
