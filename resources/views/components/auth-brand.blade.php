{{-- Panel kiri halaman masuk & pendaftaran (login, lupa/reset password, daftar mitra).
     Pemakaian: <x-auth-brand lead="...">Judul <span>bagian berwarna</span></x-auth-brand>
     Gaya: css/pages/mitra-register.css (.rg-brand, tepi kanan bergelombang di desktop). --}}
@props(['lead' => null])
<aside class="rg-brand" data-dm-keep>
    <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;">
        <a href="{{ route('landing') }}" class="rg-logos" data-leave aria-label="Kembali ke beranda Simagang">
            <img src="{{ url('storage/vendor/logo_komdigi.png') }}" alt="Komdigi">
            <img src="{{ url('storage/vendor/simagang.png') }}" alt="Simagang">
        </a>
        <x-theme-toggle class="rg-theme-mobile" />
    </div>

    <div>
        <figure class="rg-art" aria-hidden="true">
            <x-ilustrasi-kampus />
        </figure>
        <h1 class="rg-title">{{ $slot }}</h1>
        @if ($lead)
            <p class="rg-lead">{{ $lead }}</p>
        @endif
    </div>

    <div class="rg-brand__foot">© {{ date('Y') }} Simagang — BBLSDM Komdigi Makassar</div>
</aside>
