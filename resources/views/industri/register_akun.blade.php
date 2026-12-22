<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('layouts.partials.theme-head')
    <title>Pendaftaran Mitra Industri - Simagang</title>
    <link rel="shortcut icon" href="{{ url('storage/vendor/icon-komdigi.png') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/fa-subset.css') }}?v={{ @filemtime(public_path('vendor/fontawesome/fa-subset.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v={{ @filemtime(public_path('css/fonts.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/pages/mitra-register.css') }}?v={{ @filemtime(public_path('css/pages/mitra-register.css')) }}">
</head>
<body>
<div class="rg">

    <x-auth-brand lead="Daftarkan perusahaan Anda di Simagang untuk membuka lowongan, menerima pengajuan, dan memantau peserta magang dari satu tempat.">Buka peluang magang, <span>temukan talenta terbaik.</span></x-auth-brand>

    {{-- ───────── Formulir ───────── --}}
    <main class="rg-main">
        <div class="rg-top">
            <a href="{{ route('landing') }}" class="rg-home" data-leave><i class="fas fa-arrow-left"></i> Kembali ke beranda</a>
            <x-theme-toggle />
        </div>

        <div class="rg-center">
            <div class="rg-card">
                <div class="rg-head">
                    <div class="rg-card__ico"><i class="fas fa-industry"></i></div>
                    <div>
                        <h2>Buat akun mitra industri</h2>
                        <p class="rg-card__sub">Gratis. Profil perusahaan dilengkapi setelah masuk.</p>
                    </div>
                </div>

                @if(session('success'))
                    <div class="rg-alert rg-alert--ok" role="status"><i class="fas fa-circle-check"></i> <span>{{ session('success') }}</span></div>
                @endif
                @if(session('error'))
                    <div class="rg-alert rg-alert--err" role="alert"><i class="fas fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>
                @endif

                <form method="POST" action="{{ route('industri.store') }}" id="mainForm" class="rg-form" novalidate>
                    @csrf
                    <input type="hidden" name="role" value="Admin Industri">

                    <ol class="rg-stepper" aria-label="Langkah pendaftaran">
                        <li><b>1</b><span>Akun</span></li>
                        <li><b>2</b><span>Keamanan</span></li>
                    </ol>

                    <div class="rg-pane" data-step="1">

                    <div class="rg-field">
                        <label for="f_nama">Nama penanggung jawab <span class="req">*</span></label>
                        <div class="rg-wrap">
                            <i class="fas fa-user rg-ico"></i>
                            <input type="text" name="nama_admin" id="f_nama" value="{{ old('nama_admin') }}" placeholder="cth. Budi Santoso"
                                   class="rg-input @error('nama_admin') is-invalid @enderror" autocomplete="name" data-req>
                        </div>
                        @error('nama_admin')
                            <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="rg-field">
                        <label for="f_email">Email perusahaan <span class="req">*</span></label>
                        <div class="rg-wrap">
                            <i class="fas fa-envelope rg-ico"></i>
                            <input type="email" name="email" id="f_email" value="{{ old('email') }}" placeholder="admin@perusahaan.com"
                                   class="rg-input @error('email') is-invalid @enderror" autocomplete="email" data-req>
                        </div>
                        @error('email')
                            <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                        @enderror
                    </div>

                    </div>

                    <div class="rg-pane" data-step="2">
                    <div class="rg-field">
                        <label for="f_password">Password <span class="req">*</span></label>
                        <div class="rg-wrap">
                            <i class="fas fa-lock rg-ico"></i>
                            <input type="password" name="password" id="f_password" placeholder="Minimal 8 karakter"
                                   class="rg-input has-eye @error('password') is-invalid @enderror" autocomplete="new-password" data-req>
                            <button type="button" class="rg-eye" data-eye="f_password" aria-label="Tampilkan atau sembunyikan password"><i class="fas fa-eye"></i></button>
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
                        <label for="f_password2">Ulangi password <span class="req">*</span></label>
                        <div class="rg-wrap">
                            <i class="fas fa-lock rg-ico"></i>
                            <input type="password" id="f_password2" placeholder="Ketik ulang password" class="rg-input has-eye"
                                   autocomplete="new-password" data-req>
                            <button type="button" class="rg-eye" data-eye="f_password2" aria-label="Tampilkan atau sembunyikan password"><i class="fas fa-eye"></i></button>
                        </div>
                        <div class="rg-help" id="matchHint" aria-live="polite"></div>
                    </div>

                    <div class="rg-role">
                        <i class="fas fa-shield-halved"></i>
                        <span>Anda akan terdaftar sebagai <b>Admin Industri</b> dan mengelola lowongan serta peserta magang perusahaan.</span>
                    </div>

                    </div>

                    <div class="rg-actions">
                        <button type="button" class="rg-back" id="prevBtn" hidden><i class="fas fa-arrow-left"></i> Kembali</button>
                        <button type="button" class="rg-submit" id="nextBtn">Lanjut <i class="fas fa-arrow-right"></i></button>
                        <button type="submit" class="rg-submit" id="submitBtn" hidden><i class="fas fa-user-plus"></i> <span>Buat Akun Mitra</span></button>
                    </div>
                </form>

                <p class="rg-login">Sudah punya akun? <a href="{{ route('login') }}" data-leave>Masuk di sini</a></p>
            </div>
        </div>
    </main>
</div>

<script src="{{ asset('js/mitra-register.js') }}?v={{ @filemtime(public_path('js/mitra-register.js')) }}" defer></script>
</body>
</html>
