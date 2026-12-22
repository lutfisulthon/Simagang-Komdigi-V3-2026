<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    @include('layouts.partials.theme-head')
    <title>Lupa Password - Simagang</title>
    <link rel="shortcut icon" href="{{ url('storage/vendor/icon-komdigi.png') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/fa-subset.css') }}?v={{ @filemtime(public_path('vendor/fontawesome/fa-subset.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v={{ @filemtime(public_path('css/fonts.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/pages/mitra-register.css') }}?v={{ @filemtime(public_path('css/pages/mitra-register.css')) }}">
</head>
<body>
<div class="rg">

    <x-auth-brand lead="Masukkan email akun Anda. Kami kirimkan tautan untuk membuat password baru.">Lupa password? <span>Kami bantu atur ulang.</span></x-auth-brand>

    <main class="rg-main">
        <div class="rg-top">
            <a href="{{ route('login') }}" class="rg-home" data-leave><i class="fas fa-arrow-left"></i> Kembali ke halaman masuk</a>
            <x-theme-toggle />
        </div>

        <div class="rg-center">
            <div class="rg-card">
                <div class="rg-head">
                    <div class="rg-card__ico rg-card__ico--login"><i class="fas fa-envelope"></i></div>
                    <div>
                        <h2>Lupa password</h2>
                        <p class="rg-card__sub">Tautan atur ulang dikirim ke email yang terdaftar.</p>
                    </div>
                </div>

                @if(session('status'))
                    <div class="rg-alert rg-alert--ok" role="status"><i class="fas fa-circle-check"></i> <span>{{ session('status') }}</span></div>
                @endif
                @if(session('error'))
                    <div class="rg-alert rg-alert--err" role="alert"><i class="fas fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>
                @endif

                <form action="{{ route('password.email') }}" method="POST" id="mainForm" class="rg-form" novalidate>
                    @csrf

                    <div class="rg-field">
                        <label for="fp_email">Email</label>
                        <div class="rg-wrap">
                            <i class="fas fa-envelope rg-ico"></i>
                            <input type="email" name="email" id="fp_email" value="{{ old('email') }}" placeholder="email@contoh.com"
                                   class="rg-input @error('email') is-invalid @enderror" autocomplete="email" data-req autofocus>
                        </div>
                        @error('email')
                            <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="rg-submit" id="submitBtn"><i class="fas fa-paper-plane"></i> <span>Kirim Tautan Atur Ulang</span></button>
                </form>

                <p class="rg-login">Sudah ingat password? <a href="{{ route('login') }}" data-leave>Masuk di sini</a></p>
            </div>
        </div>
    </main>
</div>

<script src="{{ asset('js/mitra-register.js') }}?v={{ @filemtime(public_path('js/mitra-register.js')) }}" defer></script>
</body>
</html>
