{{-- Kartu satu mitra industri/kantor. Butuh $m (Industri dengan lowongan_dibuka). --}}
@php $logo = \App\Support\MitraPublik::logo($m); @endphp
<a href="{{ \App\Support\MitraPublik::url($m) }}" class="mp-card">
    <span class="mp-card__logo">
        @if ($logo)
            <img src="{{ $logo }}" alt="Logo {{ $m->nama_industri }}" loading="lazy">
        @else
            <span class="mp-card__ini" aria-hidden="true">{{ \App\Support\MitraPublik::inisial($m->nama_industri) }}</span>
        @endif
    </span>
    <p class="mp-card__name">{{ $m->nama_industri }}</p>
    <p class="mp-card__field">{{ $m->bidang_industri ?: 'Mitra SIMAGANG' }}</p>
    <div class="mp-chips">
        @if ($m->status === 'disetujui')<span class="mp-chip mp-chip--ok"><i class="fas fa-circle-check"></i> Terverifikasi</span>@endif
        @if ($m->kota_kabupaten)<span class="mp-chip"><i class="fas fa-location-dot"></i> {{ $m->kota_kabupaten }}</span>@endif
        @if ($m->jenis_lembaga)<span class="mp-chip"><i class="fas fa-building"></i> {{ \App\Support\MitraPublik::JENIS[$m->jenis_lembaga] ?? ucfirst($m->jenis_lembaga) }}</span>@endif
    </div>
    <div class="mp-card__foot">
        @if ($m->lowongan_dibuka > 0)
            <span class="mp-open">{{ $m->lowongan_dibuka }} lowongan dibuka</span>
        @else
            <span class="mp-open mp-open--none">Belum ada lowongan dibuka</span>
        @endif
        <span class="mp-card__go">Lihat profil <i class="fas fa-arrow-right"></i></span>
    </div>
</a>
