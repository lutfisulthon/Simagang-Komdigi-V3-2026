{{-- Section kantor/industri mitra di landing page (menggantikan daftar kartu lowongan). Data diambil sendiri supaya closure route '/' tidak perlu diubah. --}}
@php
    ['industri' => $mitraIndustri, 'ringkasan' => $mitraRingkasan] = \App\Support\MitraPublik::landing();
@endphp
<section id="daftar-lowongan" class="section-jobs py-20 bg-gradient-to-br from-slate-50 via-blue-50/30 to-indigo-50/40">
    <div class="container">
        <div class="section-header reveal">
            <span class="section-eyebrow-alt">Kantor dan Industri Mitra</span>
            <h2 class="section-title">Temukan Peluang Magang di Kantor Mitra</h2>
            <p class="section-desc">Pilih kantor penyelenggara magang, lihat profilnya, dan temukan lowongan yang sedang dibuka.</p>
        </div>

        <div class="mp-stats reveal">
            <span class="mp-stat"><i class="fas fa-building"></i><b>{{ $mitraRingkasan['industri'] }}</b> kantor dan industri</span>
            <span class="mp-stat"><i class="fas fa-briefcase"></i><b>{{ $mitraRingkasan['lowongan'] }}</b> lowongan dibuka</span>
        </div>

        <div class="mp-grid reveal">
            @forelse ($mitraIndustri as $m)
                @include('mitra-publik._card', ['m' => $m])
            @empty
                <div class="mp-empty"><i class="fas fa-building"></i>Belum ada kantor atau industri yang tampil.</div>
            @endforelse
        </div>

        <div class="mp-more reveal">
            <a href="{{ route('mitra.index') }}" class="mp-btn mp-btn--sec"><i class="fas fa-building"></i> Lihat semua mitra</a>
            <a href="{{ route('daftar_lowongan') }}" class="mp-btn mp-btn--pri"><i class="fas fa-briefcase"></i> Lihat semua lowongan</a>
        </div>
    </div>
</section>
