<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('layouts.partials.theme-head')
    <title>Pendaftaran Mitra Pendidikan - Simagang</title>
    <link rel="shortcut icon" href="{{ url('storage/vendor/icon-komdigi.png') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/fa-subset.css') }}?v={{ @filemtime(public_path('vendor/fontawesome/fa-subset.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v={{ @filemtime(public_path('css/fonts.css')) }}">
    {{-- tailwind dimuat lebih dulu (dipakai modal panduan); gaya halaman menimpanya --}}
    <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}?v={{ @filemtime(public_path('css/tailwind.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/pages/mitra-register.css') }}?v={{ @filemtime(public_path('css/pages/mitra-register.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/pages/daftarinstitusi.css') }}?v={{ @filemtime(public_path('css/pages/daftarinstitusi.css')) }}">
</head>
<body>
<div class="rg">

    <x-auth-brand lead="Daftarkan sekolah atau kampus Anda di Simagang untuk mengajukan magang ke industri mitra dan memantau perkembangan peserta.">Hubungkan siswa dan mahasiswa <span>dengan dunia kerja.</span></x-auth-brand>

    {{-- ───────── Formulir ───────── --}}
    <main class="rg-main">
        <div class="rg-top">
            <a href="{{ route('landing') }}" class="rg-home" data-leave><i class="fas fa-arrow-left"></i> Kembali ke beranda</a>
            <x-theme-toggle />
        </div>

        <div class="rg-center">
            <div class="rg-card rg-card--wide">
                <div class="rg-head">
                    <div class="rg-card__ico rg-card__ico--edu"><i class="fas fa-graduation-cap"></i></div>
                    <div>
                        <h2>Buat akun mitra pendidikan</h2>
                        <p class="rg-card__sub">Untuk sekolah dan kampus. Gratis dan tanpa biaya.</p>
                    </div>
                </div>

                <div class="rg-alert rg-alert--warn" role="note">
                    <i class="fas fa-university"></i>
                    <span>Diisi oleh <b>pihak kampus atau sekolah</b>, bukan siswa atau mahasiswa.</span>
                </div>

                @if(session('success'))
                    <div class="rg-alert rg-alert--ok" role="status"><i class="fas fa-circle-check"></i> <span>{{ session('success') }}</span></div>
                @endif
                @if(session('error'))
                    <div class="rg-alert rg-alert--err" role="alert"><i class="fas fa-circle-exclamation"></i> <span>{{ session('error') }}</span></div>
                @endif

                <form method="POST" action="{{ route('institusi.store') }}" id="mainForm" class="rg-form" novalidate>
                    @csrf

                    <ol class="rg-stepper" aria-label="Langkah pendaftaran">
                        <li><b>1</b><span>Data institusi</span></li>
                        <li><b>2</b><span>Penanggung jawab</span></li>
                        <li><b>3</b><span>Keamanan</span></li>
                    </ol>

                    {{-- 1. Data institusi --}}
                    <div class="rg-pane" data-step="1">
                        <div class="rg-grid2 rg-grid2--wide-left">

                        <div class="rg-field">
                            <label for="f_nama_institusi">Nama institusi <span class="req">*</span></label>
                            <div class="rg-wrap">
                                <i class="fas fa-school rg-ico"></i>
                                <input type="text" name="nama_institusi" id="f_nama_institusi" value="{{ old('nama_institusi') }}" placeholder="cth. SMK Negeri 1 Jakarta"
                                       class="rg-input @error('nama_institusi') is-invalid @enderror" autocomplete="organization" data-req>
                            </div>
                            @error('nama_institusi')
                                <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="rg-field">
                            <label for="f_nomor_identitas">NPSN / Kode PT <span class="req">*</span></label>
                            <div class="rg-wrap">
                                <i class="fas fa-hashtag rg-ico"></i>
                                <input type="text" name="nomor_identitas" id="f_nomor_identitas" value="{{ old('nomor_identitas') }}" placeholder="cth. 20101234"
                                       class="rg-input @error('nomor_identitas') is-invalid @enderror" autocomplete="off" data-req>
                            </div>
                            @error('nomor_identitas')
                                <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>
                        </div>

                        <div class="rg-field">
                            <label id="jenisLabel">Jenis institusi <span class="req">*</span></label>
                            <div class="rg-pills @error('jenis_institusi') is-invalid @enderror" role="radiogroup" aria-labelledby="jenisLabel" data-req-group>
                                <label class="rg-pill">
                                    <input type="radio" name="jenis_institusi" value="sekolah" {{ old('jenis_institusi')=='sekolah'?'checked':'' }}>
                                    <span><i class="fas fa-school"></i> Sekolah</span>
                                </label>
                                <label class="rg-pill">
                                    <input type="radio" name="jenis_institusi" value="kampus" {{ old('jenis_institusi')=='kampus'?'checked':'' }}>
                                    <span><i class="fas fa-university"></i> Kampus / Universitas</span>
                                </label>
                            </div>
                            @error('jenis_institusi')
                                <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="rg-collapse {{ old('jenis_institusi')=='kampus'?'show':'' }}" id="kampusFields">
                            <div>
                                <div class="rg-grid2">

                        <div class="rg-field">
                            <label for="f_fakultas">Fakultas <span class="rg-opt">(opsional)</span></label>
                            <div class="rg-wrap">
                                <i class="fas fa-building rg-ico"></i>
                                <input type="text" name="fakultas" id="f_fakultas" value="{{ old('fakultas') }}" placeholder="cth. Teknik"
                                       class="rg-input @error('fakultas') is-invalid @enderror" autocomplete="off">
                            </div>
                            @error('fakultas')
                                <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="rg-field">
                            <label for="f_departemen">Departemen / Prodi <span class="rg-opt">(opsional)</span></label>
                            <div class="rg-wrap">
                                <i class="fas fa-book-open rg-ico"></i>
                                <input type="text" name="departemen" id="f_departemen" value="{{ old('departemen') }}" placeholder="cth. Informatika"
                                       class="rg-input @error('departemen') is-invalid @enderror" autocomplete="off">
                            </div>
                            @error('departemen')
                                <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Penanggung jawab --}}
                    <div class="rg-pane" data-step="2">

                        <div class="rg-field">
                            <label for="f_nama">Nama penanggung jawab <span class="req">*</span></label>
                            <div class="rg-wrap">
                                <i class="fas fa-user rg-ico"></i>
                                <input type="text" name="nama_admin" id="f_nama" value="{{ old('nama_admin') }}" placeholder="cth. Dr. Siti Rahma"
                                       class="rg-input @error('nama_admin') is-invalid @enderror" autocomplete="name" data-req>
                            </div>
                            @error('nama_admin')
                                <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="rg-grid2">

                        <div class="rg-field">
                            <label for="f_email">Email resmi <span class="req">*</span></label>
                            <div class="rg-wrap">
                                <i class="fas fa-envelope rg-ico"></i>
                                <input type="email" name="email" id="f_email" value="{{ old('email') }}" placeholder="admin@institusi.ac.id"
                                       class="rg-input @error('email') is-invalid @enderror" autocomplete="email" data-req>
                            </div>
                            @error('email')
                                <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="rg-field">
                            <label for="f_no_hp">No. HP / WhatsApp <span class="req">*</span></label>
                            <div class="rg-wrap">
                                <i class="fas fa-phone rg-ico"></i>
                                <input type="tel" name="no_hp" id="f_no_hp" value="{{ old('no_hp') }}" placeholder="08xxxxxxxxxx"
                                       class="rg-input @error('no_hp') is-invalid @enderror" autocomplete="tel" data-req>
                            </div>
                            @error('no_hp')
                                <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>
                        </div>
                    </div>

                    {{-- 3. Keamanan --}}
                    <div class="rg-pane" data-step="3">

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
                            <span>Anda akan terdaftar sebagai <b>Admin Institusi</b> dan dapat mengajukan magang serta memantau peserta dari institusi Anda.</span>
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

<!-- ── WELCOME VIDEO MODAL ── -->
<div id="videoWelcomeModal" class="welcome-modal">
    <div class="welcome-modal-content">
        
        <!-- Header / Peringatan Penting -->
        <div class="text-center mb-4">
            <div class="w-14 h-14 bg-red-50 border border-red-200 text-red-500 rounded-full flex items-center justify-center mx-auto text-xl mb-2 animate-bounce">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h3 class="text-lg font-extrabold text-slate-800 leading-tight">PERINGATAN PENTING!</h3>
            
            <div class="mt-2.5 bg-gradient-to-r from-red-500 to-rose-600 text-white text-xs sm:text-sm font-bold px-4 py-2.5 rounded-xl shadow-md shadow-red-500/10">
                <i class="fas fa-university mr-1.5"></i> Formulir ini wajib diisi oleh pihak KAMPUS / SEKOLAH, BUKAN oleh Siswa / Mahasiswa!
            </div>
        </div>

        <!-- Video Player Frame (PERBAIKAN URL SEMAT YOUTUBE) -->
        <div class="relative w-full aspect-video rounded-2xl overflow-hidden shadow-inner bg-slate-950 border border-slate-200">
            <iframe id="tutorialVideoFrame" class="w-full h-full" 
                    src="https://www.youtube.com/embed/GorIEj-qp6A?enablejsapi=1&rel=0" 
                    title="Panduan Alur Pendaftaran Mitra" frameborder="0" 
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" 
                    allowfullscreen>
            </iframe>
        </div>

        <p class="text-[11px] text-slate-400 text-center mt-2.5 leading-relaxed">
            Silakan tonton video alur panduan di atas terlebih dahulu agar tidak terjadi kesalahan validasi data institusi Anda.
        </p>

        <!-- Action Button -->
        <div class="flex items-center justify-center mt-5 pt-3.5 border-t border-slate-100">
            <button type="button" onclick="closeWelcomeModal()" class="px-6 py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs sm:text-sm rounded-xl transition shadow-md shadow-slate-800/10 flex items-center gap-2">
                Saya Mengerti, Lewati Panduan <i class="fas fa-arrow-right text-[10px]"></i>
            </button>
        </div>

    </div>
</div>

<script src="{{ asset('js/mitra-register.js') }}?v={{ @filemtime(public_path('js/mitra-register.js')) }}" defer></script>
<script>
    // ── Modal panduan ──────────────────────────────────────────────
    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.getElementById('videoWelcomeModal');
        if (modal) setTimeout(function () { modal.classList.add('open'); }, 300);

        // Fakultas & departemen hanya untuk kampus; dikosongkan saat beralih ke sekolah
        var box = document.getElementById('kampusFields');
        document.querySelectorAll('input[name="jenis_institusi"]').forEach(function (r) {
            r.addEventListener('change', function () {
                var kampus = r.value === 'kampus' && r.checked;
                box.classList.toggle('show', kampus);
                box.querySelectorAll('input').forEach(function (i) {
                    i.tabIndex = kampus ? 0 : -1;
                    if (!kampus) i.value = '';
                });
                document.querySelector('.rg-pills').classList.remove('is-invalid');
            });
        });
        var cur = document.querySelector('input[name="jenis_institusi"]:checked');
        box.querySelectorAll('input').forEach(function (i) { i.tabIndex = cur && cur.value === 'kampus' ? 0 : -1; });
    });

    function closeWelcomeModal() {
        var modal = document.getElementById('videoWelcomeModal');
        var frame = document.getElementById('tutorialVideoFrame');
        if (modal) modal.classList.remove('open');
        // Hentikan video seketika saat modal ditutup
        if (frame) frame.src = frame.src;
    }
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeWelcomeModal(); });
</script>
</body>
</html>
