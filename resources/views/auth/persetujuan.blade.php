<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    @include('layouts.partials.theme-head')
    <title>Persetujuan Data dan NDA - Simagang</title>
    <link rel="shortcut icon" href="{{ url('storage/vendor/icon-komdigi.png') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/fa-subset.css') }}?v={{ @filemtime(public_path('vendor/fontawesome/fa-subset.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v={{ @filemtime(public_path('css/fonts.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/pages/mitra-register.css') }}?v={{ @filemtime(public_path('css/pages/mitra-register.css')) }}">
    <style>
        .psj { margin: 0 0 12px; }
        .psj label { display: flex; gap: 12px; align-items: flex-start; padding: 12px 14px; border: 1px solid rgba(100, 116, 139, .28); border-radius: 12px; font-size: 13px; line-height: 1.5; cursor: pointer; }
        .psj label:has(:checked) { border-color: #2563eb; }
        .psj b { display: block; font-size: 14px; }
        .psj input { width: 18px; height: 18px; margin: 2px 0 0; flex-shrink: 0; accent-color: #2563eb; }
        .psj-card .rg-form { margin-top: 1rem; gap: 0; }
        .psj-card .rg-submit { margin-top: 4px; }
        .psj-card .rg-login { margin-top: .8rem; }
        /* Muat satu layar tanpa scroll, termasuk di laptop dengan layar pendek. */
        @media (min-width: 1024px) {
            .rg-main { padding-top: 1rem; padding-bottom: 1rem; }
            .psj-card { padding: 1.5rem 1.75rem 1.25rem; }
        }
        .psj-keluar { padding: 0; border: 0; background: none; font: inherit; font-weight: 700; color: #2563eb; cursor: pointer; }
    </style>
</head>
<body>
<div class="rg">

    <x-auth-brand lead="Baca dan setujui dua hal ini sebelum memakai SIMAGANG. Cukup sekali, kecuali isinya berubah.">Satu langkah lagi. <span>Setujui lalu mulai.</span></x-auth-brand>

    <main class="rg-main">
        <div class="rg-top">
            <span></span>
            <x-theme-toggle />
        </div>

        <div class="rg-center">
            <div class="rg-card rg-card--wide psj-card">
                <div class="rg-head">
                    <div class="rg-card__ico rg-card__ico--login"><i class="fas fa-shield-halved"></i></div>
                    <div>
                        <h2>Persetujuan data dan NDA</h2>
                        <p class="rg-card__sub">Masuk sebagai {{ auth()->user()->name }}</p>
                    </div>
                </div>

                <form action="{{ route('persetujuan.store') }}" method="POST" class="rg-form">
                    @csrf
                    @foreach ($dokumen as $jenis => $isi)
                        <div class="psj">
                            <label>
                                <input type="checkbox" name="{{ $jenis }}" value="1" required @checked(old($jenis))>
                                <span><b>{{ $isi['judul'] }}</b>{{ $isi['isi'] }}</span>
                            </label>
                            @error($jenis)
                                <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>
                    @endforeach

                    <button type="submit" class="rg-submit"><i class="fas fa-check"></i> <span>Setuju dan Lanjutkan</span></button>
                </form>

                <form action="{{ route('logout') }}" method="POST" class="rg-login">
                    @csrf
                    Belum setuju? <button type="submit" class="psj-keluar">Keluar</button>
                </form>
            </div>
        </div>
    </main>
</div>
</body>
</html>
