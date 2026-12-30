<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    @include('layouts.partials.theme-head')
    <title>Masuk - Simagang</title>
    <link rel="shortcut icon" href="{{ url('storage/vendor/icon-komdigi.png') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/fa-subset.css') }}?v={{ @filemtime(public_path('vendor/fontawesome/fa-subset.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v={{ @filemtime(public_path('css/fonts.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/pages/mitra-register.css') }}?v={{ @filemtime(public_path('css/pages/mitra-register.css')) }}">
</head>
<body>
<div class="rg">

    <x-auth-brand lead="Satu akun untuk peserta, mentor, dan mitra. Masuk untuk melihat kegiatan, perkembangan, dan pengajuan terbaru.">Selamat datang kembali, <span>lanjutkan kegiatan magang Anda.</span></x-auth-brand>

    {{-- ───────── Formulir ───────── --}}
    <main class="rg-main">
        <div class="rg-top">
            <a href="{{ route('landing') }}" class="rg-home" data-leave><i class="fas fa-arrow-left"></i> Kembali ke beranda</a>
            <x-theme-toggle />
        </div>

        <div class="rg-center">
            <div class="rg-card">
                <div class="rg-head">
                    <div class="rg-card__ico rg-card__ico--login"><i class="fas fa-lock"></i></div>
                    <div>
                        <h2>Masuk ke akun Anda</h2>
                        <p class="rg-card__sub">Gunakan email dan password yang terdaftar.</p>
                    </div>
                </div>

                @if(session('status'))
                    <div class="rg-alert rg-alert--ok" role="status"><i class="fas fa-circle-check"></i> <span>{{ session('status') }}</span></div>
                @endif
                @if(session('info'))
                    <div class="rg-alert rg-alert--info" role="status"><i class="fas fa-circle-info"></i> <span>{{ session('info') }}</span></div>
                @endif
                @if(session('success'))
                    <div class="rg-alert rg-alert--ok" role="status"><i class="fas fa-circle-check"></i> <span>{{ session('success') }}</span></div>
                @endif
                @if(session('error'))
                    <div class="rg-alert rg-alert--err" role="alert"><i class="fas fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>
                @endif

                <form action="{{ route('login') }}" method="POST" id="mainForm" class="rg-form" novalidate>
                    @csrf

                    <div class="rg-field">
                        <label for="login_email">Email</label>
                        <div class="rg-wrap">
                            <i class="fas fa-envelope rg-ico"></i>
                            <input type="email" name="email" id="login_email" value="{{ old('email') }}" placeholder="email@contoh.com"
                                   class="rg-input @error('email') is-invalid @enderror" autocomplete="username" data-req autofocus>
                        </div>
                        @error('email')
                            <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="rg-field">
                        <label for="login_password">Password</label>
                        <div class="rg-wrap">
                            <i class="fas fa-lock rg-ico"></i>
                            <input type="password" name="password" id="login_password" placeholder="Masukkan password"
                                   class="rg-input has-eye @error('email') is-invalid @enderror" autocomplete="current-password" data-req>
                            <button type="button" class="rg-eye" data-eye="login_password" aria-label="Tampilkan atau sembunyikan password"><i class="fas fa-eye-slash"></i></button>
                        </div>
                    </div>

                    <div class="rg-row">
                        <label class="rg-check"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
                        <a href="{{ route('password.request') }}" class="rg-link" data-leave>Lupa password?</a>
                    </div>

                    <button type="submit" class="rg-submit" id="submitBtn"><i class="fas fa-right-to-bracket"></i> <span>Masuk</span></button>
                </form>

                <div class="rg-join">
                    <span>Peserta magang? Didaftarkan oleh kampus atau sekolah.</span>
                    <span>Mitra baru? Ajukan akun <a href="{{ route('institusi.create') }}" data-leave>Pendidikan</a><span class="dot">·</span><a href="{{ route('industri.create') }}" data-leave>Industri</a></span>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="{{ asset('js/mitra-register.js') }}?v={{ @filemtime(public_path('js/mitra-register.js')) }}" defer></script>
</body>
</html>
