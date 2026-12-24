{{-- Section institusi pendidikan mitra di landing page. Data diambil sendiri supaya closure route '/' tidak perlu diubah. --}}
@php
    ['logo' => $mitraLogo, 'ringkasan' => $mitraRingkasan] = \App\Support\MitraPublik::landing();
@endphp
<section id="partners" class="section-partners">
    <div class="container">
        <div class="section-header reveal">
            <span class="section-eyebrow-alt">Mitra Pendidikan</span>
            <h2 class="section-title">Institusi Pendidikan yang Telah Bergabung</h2>
            <p class="section-desc">Kampus dan sekolah yang mengirim pesertanya magang lewat SIMAGANG.</p>
        </div>

        <div class="mp-stats reveal">
            <span class="mp-stat"><i class="fas fa-graduation-cap"></i><b>{{ $mitraRingkasan['pendidikan'] }}</b> institusi pendidikan</span>
        </div>

        <div class="mp-logos mp-logos--landing reveal">
            @forelse ($mitraLogo->take(10) as $src)
                <div class="mp-logos__item"><img src="{{ $src }}" alt="Logo institusi pendidikan mitra" loading="lazy"></div>
            @empty
                <div class="mp-empty"><i class="fas fa-graduation-cap"></i>Belum ada logo institusi pendidikan.</div>
            @endforelse
        </div>

        @if ($mitraLogo->count() > 10)
            <div class="mp-more reveal">
                <a href="{{ route('mitra.index', ['tab' => 'pendidikan']) }}" class="mp-btn mp-btn--sec"><i class="fas fa-graduation-cap"></i> Lihat semua institusi</a>
            </div>
        @endif

        <div class="mp-join reveal">
            <p><b>Kantor atau institusimu ingin bergabung?</b>Ajukan akun mitra. Setelah diverifikasi admin, kantormu tampil di halaman mitra ini.</p>
            <div class="mp-join__act">
                <a href="{{ route('industri.create') }}" class="mp-btn mp-btn--pri"><i class="fas fa-building"></i> Ajukan akun industri</a>
                <a href="{{ route('institusi.create') }}" class="mp-btn mp-btn--sec"><i class="fas fa-graduation-cap"></i> Ajukan akun pendidikan</a>
            </div>
        </div>
    </div>
</section>
