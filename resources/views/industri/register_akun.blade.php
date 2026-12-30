<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('layouts.partials.theme-head')
    <title>Pengajuan Akun Mitra Industri - Simagang</title>
    <link rel="shortcut icon" href="{{ url('storage/vendor/icon-komdigi.png') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/fa-subset.css') }}?v={{ @filemtime(public_path('vendor/fontawesome/fa-subset.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v={{ @filemtime(public_path('css/fonts.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/pages/mitra-register.css') }}?v={{ @filemtime(public_path('css/pages/mitra-register.css')) }}">
</head>
<body>
<div class="rg">

    <x-auth-brand lead="Ajukan akun perusahaan Anda di Simagang untuk membuka lowongan, menerima pengajuan, dan memantau peserta magang dari satu tempat.">Buka peluang magang, <span>temukan talenta terbaik.</span></x-auth-brand>

    {{-- ───────── Formulir ───────── --}}
    <main class="rg-main">
        <div class="rg-top">
            <a href="{{ route('landing') }}" class="rg-home" data-leave><i class="fas fa-arrow-left"></i> Kembali ke beranda</a>
            <x-theme-toggle />
        </div>

        <div class="rg-center">
            <div class="rg-card rg-card--wide">
                <div class="rg-head">
                    <div class="rg-card__ico"><i class="fas fa-industry"></i></div>
                    <div>
                        <h2>Ajukan akun mitra industri</h2>
                        <p class="rg-card__sub">Gratis. Akun aktif penuh setelah diverifikasi admin.</p>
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

                    <ol class="rg-stepper" aria-label="Langkah pendaftaran">
                        <li><b>1</b><span>Akun</span></li>
                        <li><b>2</b><span>Data kantor</span></li>
                        <li><b>3</b><span>Lokasi</span></li>
                        <li><b>4</b><span>Keamanan</span></li>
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
                        <label for="f_email">Email login <span class="req">*</span></label>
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
                        <label for="f_nama_industri">Nama kantor/industri <span class="req">*</span></label>
                        <div class="rg-wrap">
                            <i class="fas fa-building rg-ico"></i>
                            <input type="text" name="nama_industri" id="f_nama_industri" value="{{ old('nama_industri') }}" placeholder="cth. PT Digital Nusantara"
                                   class="rg-input @error('nama_industri') is-invalid @enderror" autocomplete="organization" data-req>
                        </div>
                        @error('nama_industri')
                            <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="rg-grid2">
                    <div class="rg-field">
                        <label for="f_jenis_lembaga">Jenis lembaga <span class="req">*</span></label>
                        <div class="rg-wrap">
                            <i class="fas fa-sitemap rg-ico"></i>
                            <select name="jenis_lembaga" id="f_jenis_lembaga" class="rg-input @error('jenis_lembaga') is-invalid @enderror" data-req>
                                <option value="">Pilih jenis</option>
                                <option value="pemerintah" @selected(old('jenis_lembaga') === 'pemerintah')>Lembaga Pemerintah</option>
                                <option value="swasta" @selected(old('jenis_lembaga') === 'swasta')>Lembaga Swasta/Industri</option>
                            </select>
                        </div>
                        @error('jenis_lembaga')
                            <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="rg-field">
                        <label for="f_bidang_industri">Bidang <span class="req">*</span></label>
                        <div class="rg-wrap">
                            <i class="fas fa-briefcase rg-ico"></i>
                            <input type="text" name="bidang_industri" id="f_bidang_industri" value="{{ old('bidang_industri') }}" placeholder="cth. Teknologi Informasi"
                                   class="rg-input @error('bidang_industri') is-invalid @enderror" autocomplete="off" data-req>
                        </div>
                        @error('bidang_industri')
                            <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                        @enderror
                    </div>
                    </div>

                    <div class="rg-grid2">
                    <div class="rg-field">
                        <label for="f_email_industri">Email kantor <span class="req">*</span></label>
                        <div class="rg-wrap">
                            <i class="fas fa-envelope rg-ico"></i>
                            <input type="email" name="email_industri" id="f_email_industri" value="{{ old('email_industri') }}" placeholder="info@perusahaan.com"
                                   class="rg-input @error('email_industri') is-invalid @enderror" autocomplete="off" data-req>
                        </div>
                        @error('email_industri')
                            <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="rg-field">
                        <label for="f_nomor_telepon_industri">Telepon kantor <span class="req">*</span></label>
                        <div class="rg-wrap">
                            <i class="fas fa-phone rg-ico"></i>
                            <input type="tel" name="nomor_telepon_industri" id="f_nomor_telepon_industri" value="{{ old('nomor_telepon_industri') }}" placeholder="cth. 0411-123456"
                                   class="rg-input @error('nomor_telepon_industri') is-invalid @enderror" autocomplete="off" data-req>
                        </div>
                        @error('nomor_telepon_industri')
                            <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                        @enderror
                    </div>
                    </div>

                    <div class="rg-field">
                        <label for="f_nib">NIB <span class="rg-opt">(opsional)</span></label>
                        <div class="rg-wrap">
                            <i class="fas fa-id-card rg-ico"></i>
                            <input type="text" name="nib" id="f_nib" value="{{ old('nib') }}" placeholder="Nomor Induk Berusaha"
                                   class="rg-input @error('nib') is-invalid @enderror" autocomplete="off">
                        </div>
                        @error('nib')
                            <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                        @enderror
                    </div>
                    </div>

                    <div class="rg-pane" data-step="3">
                    <div class="rg-field">
                        <label for="f_alamat_industri">Alamat kantor <span class="req">*</span></label>
                        <div class="rg-wrap">
                            <i class="fas fa-location-dot rg-ico"></i>
                            <input type="text" name="alamat_industri" id="f_alamat_industri" value="{{ old('alamat_industri') }}" placeholder="cth. Jl. Merdeka No. 10"
                                   class="rg-input @error('alamat_industri') is-invalid @enderror" autocomplete="street-address" data-req>
                        </div>
                        @error('alamat_industri')
                            <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="rg-grid2">
                    <div class="rg-field">
                        <label for="f_provinsi">Provinsi <span class="req">*</span></label>
                        <div class="rg-wrap">
                            <i class="fas fa-map rg-ico"></i>
                            <select name="provinsi" id="f_provinsi" class="rg-input @error('provinsi') is-invalid @enderror" data-old="{{ old('provinsi') }}" data-req>
                                <option value="">Memuat daftar provinsi…</option>
                            </select>
                        </div>
                        @error('provinsi')
                            <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="rg-field">
                        <label for="f_kota_kabupaten">Kota/kabupaten <span class="req">*</span></label>
                        <div class="rg-wrap">
                            <i class="fas fa-flag rg-ico"></i>
                            <select name="kota_kabupaten" id="f_kota_kabupaten" class="rg-input @error('kota_kabupaten') is-invalid @enderror" data-old="{{ old('kota_kabupaten') }}" disabled data-req>
                                <option value="">Pilih provinsi dulu</option>
                            </select>
                        </div>
                        @error('kota_kabupaten')
                            <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                        @enderror
                    </div>
                    </div>

                    <div class="rg-field">
                        <label for="f_zona_waktu">Zona waktu <span class="req">*</span> <span class="rg-opt" id="zonaOtomatis" hidden>otomatis dari provinsi</span></label>
                        <div class="rg-wrap">
                            <i class="fas fa-clock rg-ico"></i>
                            <select name="zona_waktu" id="f_zona_waktu" class="rg-input @error('zona_waktu') is-invalid @enderror" data-req>
                                @foreach(\App\Models\Tenant::ZONA_WAKTU as $tz => $label)
                                    <option value="{{ $tz }}" @selected(old('zona_waktu', 'Asia/Makassar') === $tz)>{{ $label }} ({{ $tz }})</option>
                                @endforeach
                            </select>
                        </div>
                        @error('zona_waktu')
                            <div class="rg-err"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="rg-help">Zona waktu dipakai untuk jam absensi peserta di kantor Anda. Data kantor bisa diubah lagi lewat menu Profil setelah masuk.</div>
                    </div>

                    <div class="rg-pane" data-step="4">
                    <div class="rg-field">
                        <label for="f_password">Password <span class="req">*</span></label>
                        <div class="rg-wrap">
                            <i class="fas fa-lock rg-ico"></i>
                            <input type="password" name="password" id="f_password" placeholder="Minimal 8 karakter"
                                   class="rg-input has-eye @error('password') is-invalid @enderror" autocomplete="new-password" data-req>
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
                        <label for="f_password2">Ulangi password <span class="req">*</span></label>
                        <div class="rg-wrap">
                            <i class="fas fa-lock rg-ico"></i>
                            <input type="password" id="f_password2" name="password_confirmation" placeholder="Ketik ulang password" class="rg-input has-eye"
                                   autocomplete="new-password" data-req>
                            <button type="button" class="rg-eye" data-eye="f_password2" aria-label="Tampilkan atau sembunyikan password"><i class="fas fa-eye-slash"></i></button>
                        </div>
                        <div class="rg-help" id="matchHint" aria-live="polite"></div>
                    </div>

                    <div class="rg-role">
                        <i class="fas fa-shield-halved"></i>
                        <span>Setelah akun dibuat: <b>lengkapi profil</b>, lalu <b>ajukan verifikasi</b>. Menu lowongan dan peserta terbuka setelah admin menyetujui.</span>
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
<script>
    // Provinsi → kota/kabupaten & zona waktu. Data: public/data/wilayah-indonesia.json (Kepmendagri 2025).
    (function () {
        const prov = document.getElementById('f_provinsi');
        const kota = document.getElementById('f_kota_kabupaten');
        const zona = document.getElementById('f_zona_waktu');
        let wilayah = [];

        function isi(select, petunjuk, daftar) {
            select.replaceChildren(new Option(petunjuk, ''), ...daftar.map((n) => new Option(n, n)));
        }
        function isiKota() {
            const p = wilayah.find((w) => w.nama === prov.value);
            isi(kota, p ? 'Pilih kota/kabupaten' : 'Pilih provinsi dulu', p ? p.kota : []);
            kota.disabled = !p;
            return p;
        }

        prov.addEventListener('change', () => {
            const p = isiKota();
            if (p) zona.value = p.zona;
            document.getElementById('zonaOtomatis').hidden = !p;
        });

        fetch(@json(asset('data/wilayah-indonesia.json')))
            .then((r) => r.json())
            .then((data) => {
                wilayah = data.provinsi;
                isi(prov, 'Pilih provinsi', wilayah.map((w) => w.nama));
                // Kembali dari validasi server: pulihkan pilihan tanpa menimpa zona waktu yang dipilih user
                if (prov.dataset.old) {
                    prov.value = prov.dataset.old;
                    if (isiKota()) kota.value = kota.dataset.old;
                }
            })
            .catch(() => isi(prov, 'Gagal memuat, muat ulang halaman', []));
    })();
</script>
</body>
</html>
