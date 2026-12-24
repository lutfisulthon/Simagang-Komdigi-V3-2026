{{--
    Ikon gerigi + panel pengaturan: saklar Tutorial otomatis, Panduan penggunaan, dan Buku Manual.
    (Mode gelap sekarang tombol tersendiri: components/theme-toggle.)
    Perilakunya: public/js/dark-mode.js (buka/tutup panel), public/js/workspace/tour.js (saklar tutorial),
    public/js/page-guide.js (Panduan & Manual). Pastikan layouts.partials.theme-head dimuat di <head>.
--}}
@php($themeMenuId = 'sm-theme-' . \Illuminate\Support\Str::random(6))
<div {{ $attributes->class(['sm-theme']) }} data-theme-menu>
    <button type="button" class="sm-theme__btn" data-theme-trigger aria-haspopup="true" aria-expanded="false"
            aria-controls="{{ $themeMenuId }}" aria-label="Pengaturan" title="Pengaturan">
        <i class="fas fa-gear" aria-hidden="true"></i>
    </button>
    <div class="sm-theme__panel" id="{{ $themeMenuId }}" role="group" aria-label="Pengaturan" hidden>
        <p class="sm-theme__title">Pengaturan</p>

        {{-- Tutorial otomatis: selalu bisa dinyalakan/dimatikan. Pilihan disimpan per akun di browser dan tidak
             berubah sendiri saat keluar-masuk; diatur public/js/workspace/tour.js (halaman Workspace) atau public/js/page-guide.js (peran tanpa Workspace, mis. industri). --}}
        <div class="sm-theme__row" data-tour-row hidden>
            <span class="sm-theme__icon" aria-hidden="true"><i class="fas fa-graduation-cap"></i></span>
            <span class="sm-theme__text" id="{{ $themeMenuId }}-tour-label">
                <strong>Tutorial otomatis</strong>
                <small>Tampilkan panduan singkat di halaman baru</small>
            </span>
            <button type="button" role="switch" class="sm-switch" data-tour-switch aria-checked="true" aria-labelledby="{{ $themeMenuId }}-tour-label"><span></span></button>
        </div>

        {{-- Ikon menu sidebar: berwarna (bawaan), polos, atau tanpa ikon. Disimpan di browser; public/js/nav-icons.js.
             Baris ini disembunyikan di halaman yang tidak punya sidebar. --}}
        <div class="sm-theme__row sm-theme__row--stack" data-navicons-row hidden>
            <span class="sm-theme__text">
                <strong>Ikon menu</strong>
                <small>Tampilan ikon di menu samping</small>
            </span>
            <div class="sm-seg" role="radiogroup" aria-label="Ikon menu">
                <button type="button" role="radio" aria-checked="true" data-navicons="color">Berwarna</button>
                <button type="button" role="radio" aria-checked="false" data-navicons="mono">Polos</button>
                <button type="button" role="radio" aria-checked="false" data-navicons="none">Tanpa ikon</button>
            </div>
        </div>

        {{-- Panduan & Buku Manual (dulu di dasar sidebar). Tampil bila public/js/page-guide.js termuat di halaman. --}}
        @auth
            <div class="sm-theme__links" data-guide-links hidden>
                <button type="button" class="sm-theme__link" data-guide-link="panduan" title="Panduan penggunaan: tutorial tiap halaman">
                    <span class="sm-theme__icon" aria-hidden="true"><i class="fas fa-circle-question"></i></span>
                    <span class="sm-theme__text"><strong>Panduan</strong><small>Tutorial halaman ini dan menu lainnya</small></span>
                </button>
                <a href="{{ asset('unduhan/Buku-Manual-SIMAGANG.pdf') }}" target="_blank" rel="noopener" class="sm-theme__link" data-guide-link="manual" title="Buku Manual (PDF): baca atau unduh">
                    <span class="sm-theme__icon sm-theme__icon--doc" aria-hidden="true"><i class="fas fa-file-pdf"></i></span>
                    <span class="sm-theme__text"><strong>Buku Manual</strong><small>Baca atau unduh panduan lengkap (PDF)</small></span>
                </a>
            </div>
        @endauth
    </div>
</div>
