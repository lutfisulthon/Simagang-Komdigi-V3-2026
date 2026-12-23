<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.partials.theme-head')
    <title>@yield('title') · SIMAGANG</title>
    <meta name="description" content="@yield('description', 'Mitra SIMAGANG: kantor, industri, dan institusi pendidikan yang telah bergabung.')">
    <link rel="icon" type="image/png" href="{{ url('storage/vendor/icon-komdigi.png') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/fa-subset.css') }}?v={{ @filemtime(public_path('vendor/fontawesome/fa-subset.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/fonts-poppins.css') }}?v={{ @filemtime(public_path('css/fonts-poppins.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/page-ui.css') }}?v={{ @filemtime(public_path('css/page-ui.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/pages/mitra-publik.css') }}?v={{ @filemtime(public_path('css/pages/mitra-publik.css')) }}">
</head>
<body class="mp-page">
    <header class="mp-bar">
        <div class="mp-bar__in">
            <a href="{{ route('landing') }}" class="mp-bar__brand"><img src="{{ url('storage/vendor/simagang.png') }}" alt="SIMAGANG"></a>
            <nav class="mp-bar__nav">
                <a href="{{ route('landing') }}" class="mp-navlink">Beranda</a>
                <a href="{{ route('daftar_lowongan') }}" class="mp-navlink">Lowongan</a>
                <a href="{{ route('mitra.index') }}" class="mp-navlink">Mitra</a>
                <x-theme-toggle />
                <a href="{{ route('login') }}" class="mp-btn mp-btn--pri">Masuk</a>
            </nav>
        </div>
    </header>
    <main class="mp-wrap">
        @yield('content')
    </main>
</body>
</html>
