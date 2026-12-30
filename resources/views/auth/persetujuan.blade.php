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
        .psj { margin: 0 0 22px; }
        .psj h3 { margin: 0 0 8px; font-size: 15px; font-weight: 800; }
        .psj ul { margin: 0 0 12px; padding-left: 20px; font-size: 13.5px; line-height: 1.6; }
        .psj li + li { margin-top: 4px; }
        .psj label { display: flex; gap: 10px; align-items: flex-start; font-size: 13.5px; font-weight: 700; line-height: 1.5; cursor: pointer; }
        .psj input { width: 18px; height: 18px; margin-top: 1px; flex-shrink: 0; accent-color: #2563eb; }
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
            <div class="rg-card">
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
                        <section class="psj">
                            <h3>{{ $isi['judul'] }}</h3>
                            <ul>
                                @foreach ($isi['poin'] as $poin)
                                    <li>{{ $poin }}</li>
                                @endforeach
                            </ul>
                            <label>
                                <input type="checkbox" name="{{ $jenis }}" value="1" required @checked(old($jenis))>
                                <span>{{ $isi['pernyataan'] }}</span>
                            </label>
                            @error($jenis)
                                <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </section>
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
