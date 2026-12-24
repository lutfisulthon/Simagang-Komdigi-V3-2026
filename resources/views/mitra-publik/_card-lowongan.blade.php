{{-- Kartu satu lowongan, gayanya sama dengan kartu mitra (_card). Butuh $l (Lowongan dengan relasi industri). --}}
@php
    $ind = $l->industri;
    $logo = $ind ? \App\Support\MitraPublik::logo($ind) : null;
    $nama = $ind->nama_industri ?? 'BBLSDM Komdigi Makassar';
    $alamat = collect([$ind?->alamat_industri, $ind?->kota_kabupaten])->filter(fn ($v) => filled($v) && $v !== '-')->unique()->implode(', ');
    $buka = ($l->status ?? 'dibuka') === 'dibuka';
@endphp
<a href="{{ $ind ? \App\Support\MitraPublik::url($ind) . '#lowongan' : route('mitra.index') }}" class="mp-card">
    <span class="mp-card__logo">
        @if ($logo)
            <img src="{{ $logo }}" alt="Logo {{ $nama }}" loading="lazy">
        @else
            <span class="mp-card__ini" aria-hidden="true">{{ \App\Support\MitraPublik::inisial($nama) }}</span>
        @endif
    </span>
    <p class="mp-card__name">{{ $l->judul_lowongan ?: $l->posisi_magang }}</p>
    <p class="mp-card__field">{{ $nama }}</p>
    <div class="mp-chips">
        @if ($l->posisi_magang)<span class="mp-chip"><i class="fas fa-user-tie"></i> {{ $l->posisi_magang }}</span>@endif
        @if ($l->divisi)<span class="mp-chip"><i class="fas fa-layer-group"></i> {{ $l->divisi }}</span>@endif
        @if ($l->durasi_magang)<span class="mp-chip"><i class="fas fa-clock"></i> {{ is_numeric($l->durasi_magang) ? $l->durasi_magang . ' bulan' : $l->durasi_magang }}</span>@endif
        <span class="mp-chip"><i class="fas fa-users"></i> {{ $l->kuota_peserta ?? 0 }} peserta</span>
        @if ($alamat)<span class="mp-chip" title="{{ $alamat }}"><i class="fas fa-location-dot"></i> {{ \Illuminate\Support\Str::limit($alamat, 45) }}</span>@endif
    </div>
    <div class="mp-card__foot">
        <span class="mp-open {{ $buka ? '' : 'mp-open--none' }}">{{ $buka ? 'Dibuka' : 'Ditutup' }} · {{ optional($l->created_at)->locale('id')->translatedFormat('d M Y') }}</span>
        <span class="mp-card__go">Lihat kantor <i class="fas fa-arrow-right"></i></span>
    </div>
</a>
