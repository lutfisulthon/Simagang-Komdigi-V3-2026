<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    @include('layouts.partials.theme-head')
    <title>Atur Ulang Password - Simagang</title>
    <link rel="shortcut icon" href="{{ url('storage/vendor/icon-komdigi.png') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/fa-subset.css') }}?v={{ @filemtime(public_path('vendor/fontawesome/fa-subset.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v={{ @filemtime(public_path('css/fonts.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/pages/mitra-register.css') }}?v={{ @filemtime(public_path('css/pages/mitra-register.css')) }}">
</head>
<body>
<div class="rg">

    <x-auth-brand lead="Buat password baru untuk akun Anda, lalu masuk kembali seperti biasa.">Atur ulang password, <span>lanjutkan kegiatan Anda.</span></x-auth-brand>

    <main class="rg-main">
        <div class="rg-top">
            <a href="{{ route('login') }}" class="rg-home" data-leave><i class="fas fa-arrow-left"></i> Kembali ke halaman masuk</a>
            <x-theme-toggle />
        </div>

        <div class="rg-center">
            <div class="rg-card">
                <div class="rg-head">
                    <div class="rg-card__ico rg-card__ico--login"><i class="fas fa-key"></i></div>
                    <div>
                        <h2>Buat password baru</h2>
                        <p class="rg-card__sub">Minimal 8 karakter, berisi huruf dan angka.</p>
                    </div>
                </div>

                <form action="{{ route('password.update') }}" method="POST" id="mainForm" class="rg-form" novalidate>
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="rg-field">
                        <label for="rp_email">Email</label>
                        <div class="rg-wrap">
                            <i class="fas fa-envelope rg-ico"></i>
                            <input type="email" name="email" id="rp_email" value="{{ old('email', $email) }}" readonly
                                   class="rg-input rg-input--ro @error('email') is-invalid @enderror" autocomplete="username">
                        </div>
                        @error('email')
                            <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="rg-field">
                        <label for="f_password">Password baru</label>
                        <div class="rg-wrap">
                            <i class="fas fa-lock rg-ico"></i>
                            <input type="password" name="password" id="f_password" placeholder="Minimal 8 karakter"
                                   class="rg-input has-eye @error('password') is-invalid @enderror" autocomplete="new-password" data-req autofocus>
                            <button type="button" class="rg-eye" data-eye="f_password" aria-label="Tampilkan atau sembunyikan password"><i class="fas fa-eye-slash"></i></button>
                        </div>
                        <div class="rg-meterrow">
                            <div class="rg-meter" aria-hidden="true"><i id="strengthFill"></i></div>
                            <span class="rg-strength" id="strengthHint" aria-live="polite"></span>
                        </div>
                        <ul class="rg-rules">
                            <li id="r-len"><i class="fas fa-circle-dot"></i> Min. 8 karakter</li>
                            <li id="r-letter"><i class="fas fa-circle-dot"></i> Huruf</li>
                            <li id="r-num"><i class="fas fa-circle-dot"></i> Angka</li>
                            <li id="r-upper" class="opt"><i class="fas fa-circle-dot"></i> Huruf besar (disarankan)</li>
                            <li id="r-sym" class="opt"><i class="fas fa-circle-dot"></i> Simbol (disarankan)</li>
                        </ul>
                        @error('password')
                            <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="rg-field">
                        <label for="f_password2">Ulangi password baru</label>
                        <div class="rg-wrap">
                            <i class="fas fa-lock rg-ico"></i>
                            <input type="password" name="password_confirmation" id="f_password2" placeholder="Ketik ulang password" class="rg-input has-eye"
                                   autocomplete="new-password" data-req>
                            <button type="button" class="rg-eye" data-eye="f_password2" aria-label="Tampilkan atau sembunyikan password"><i class="fas fa-eye-slash"></i></button>
                        </div>
                        <div class="rg-help" id="matchHint" aria-live="polite"></div>
                    </div>

                    <button type="submit" class="rg-submit" id="submitBtn"><i class="fas fa-floppy-disk"></i> <span>Simpan Password Baru</span></button>
                </form>

                <p class="rg-login">Batal? <a href="{{ route('login') }}" data-leave>Kembali ke halaman masuk</a></p>
            </div>
        </div>
    </main>
</div>

<script src="{{ asset('js/mitra-register.js') }}?v={{ @filemtime(public_path('js/mitra-register.js')) }}" defer></script>
</body>
</html>
