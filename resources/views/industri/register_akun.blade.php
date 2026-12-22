<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @include('layouts.partials.theme-head')
    <title>Pendaftaran Industri - Simagang</title>
    <link rel="shortcut icon" href="{{ url('storage/vendor/icon-komdigi.png') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/fa-subset.css') }}?v={{ @filemtime(public_path('vendor/fontawesome/fa-subset.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v={{ @filemtime(public_path('css/fonts.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/pages/industri-register-akun.css') }}?v={{ @filemtime(public_path('css/pages/industri-register-akun.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}?v={{ @filemtime(public_path('css/tailwind.css')) }}">
</head>
<body>
<div class="page-wrap">
    <div style="max-width:720px; margin:0 auto;">

        {{-- ── Alerts ── --}}
        @if(session('success'))
        <div class="alert-success">
            <i class="fas fa-circle-check"></i>
            {{ session('success') }}
        </div>
        @endif

        @if(session('error') || $errors->any())
        <div class="alert-error">
            @if(session('error'))
                <div style="display:flex;align-items:center;gap:8px;font-weight:700;margin-bottom:4px;">
                    <i class="fas fa-circle-exclamation"></i>{{ session('error') }}
                </div>
            @endif
            @if($errors->any())
                <ul style="list-style:disc;padding-left:22px;margin-top:4px;font-size:13px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
        @endif

        {{-- ── Hero ── --}}
        <div class="hero">
            <div class="hero-inner">
                <div class="hero-left">
                    <div class="hero-avatar">
                        <i class="fas fa-industry"></i>
                    </div>
                    <div>
                        <div class="hero-eyebrow">Industri Dashboard</div>
                        <div class="hero-title">Daftar Kantor/Industri</div>
                        <div class="hero-sub">Daftarkan kantor Anda untuk menyelenggarakan dan mengelola magang di SIMAGANG.</div>
                    </div>
                </div>
                <a href="{{ route('login') }}" class="btn-login-hero">
                    <i class="fas fa-right-to-bracket"></i> Sudah punya akun? Login
                </a>
            </div>
        </div>

        {{-- ── Step Progress ── --}}
        <div class="progress-card">
            <div class="steps">
                <div class="step-item">
                    <div class="step-dot active" id="sd1">1</div>
                    <div class="step-text">
                        <div class="step-num">Langkah 1</div>
                        <div class="step-lbl active" id="sl1">Informasi akun</div>
                    </div>
                    <div class="step-line" id="line1"></div>
                </div>
                <div class="step-item">
                    <div class="step-dot" id="sd2">2</div>
                    <div class="step-text">
                        <div class="step-num">Langkah 2</div>
                        <div class="step-lbl" id="sl2">Data kantor</div>
                    </div>
                    <div class="step-line" id="line2"></div>
                </div>
                <div class="step-item">
                    <div class="step-dot" id="sd3">3</div>
                    <div class="step-text">
                        <div class="step-num">Langkah 3</div>
                        <div class="step-lbl" id="sl3">Keamanan</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ── Form ── --}}
        <form method="POST" action="{{ route('industri.store') }}" enctype="multipart/form-data" id="mainForm">
            @csrf

            {{-- ── Section 1: Informasi Akun ── --}}
            <div class="section-card">
                <div class="section-header" onclick="toggleSection('s1')">
                    <div class="section-icon blue"><i class="fas fa-user-tie"></i></div>
                    <div>
                        <h2>Informasi Akun</h2>
                        <p>Penanggung jawab yang akan login mengelola kantor</p>
                    </div>
                    <i class="fas fa-chevron-down chevron open" id="s1-chev"></i>
                </div>
                <div class="section-body" id="s1-body">

                    <div class="field">
                        <label class="field-label">Nama Penanggung Jawab <span class="req">*</span></label>
                        <div class="input-wrap has-icon">
                            <i class="fas fa-user input-icon"></i>
                            <input type="text" name="nama_admin" id="f_nama"
                                value="{{ old('nama_admin') }}"
                                placeholder="cth. Budi Santoso"
                                class="field-input" required oninput="liveProgress()">
                        </div>
                        @error('nama_admin')
                            <div class="field-error"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="field">
                        <label class="field-label">Email <span class="req">*</span></label>
                        <div class="input-wrap has-icon">
                            <i class="fas fa-envelope input-icon"></i>
                            <input type="email" name="email" id="f_email"
                                value="{{ old('email') }}"
                                placeholder="admin@perusahaan.com"
                                class="field-input" required oninput="liveProgress()">
                        </div>
                        @error('email')
                            <div class="field-error"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                        @enderror
                    </div>

                </div>
            </div>

            {{-- ── Section 2: Data Kantor ── --}}
            <div class="section-card">
                <div class="section-header" onclick="toggleSection('s3')">
                    <div class="section-icon blue"><i class="fas fa-building"></i></div>
                    <div>
                        <h2>Data Kantor</h2>
                        <p>Identitas kantor/industri yang menyelenggarakan magang</p>
                    </div>
                    <i class="fas fa-chevron-down chevron open" id="s3-chev"></i>
                </div>
                <div class="section-body" id="s3-body">

                        <div class="field" style="grid-column: 1 / -1;">
                            <label class="field-label">Nama Kantor/Industri <span class="req">*</span></label>
                            <div class="input-wrap has-icon">
                                <i class="fas fa-building input-icon"></i>
                                <input type="text" name="nama_industri" id="f_nama_industri" value="{{ old('nama_industri') }}"
                                    placeholder="cth. PT Digital Nusantara" class="field-input" required oninput="liveProgress()">
                            </div>
                            @error('nama_industri')
                                <div class="field-error"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>

                    <div class="grid-2">
                        <div class="field">
                            <label class="field-label">Jenis Lembaga <span class="req">*</span></label>
                            <div class="input-wrap has-icon">
                                <i class="fas fa-sitemap input-icon"></i>
                                <select name="jenis_lembaga" id="f_jenis_lembaga" class="field-input" required onchange="liveProgress()">
                                    <option value="">Pilih jenis lembaga</option>
                                    <option value="pemerintah" @selected(old('jenis_lembaga') === 'pemerintah')>Lembaga Pemerintah</option>
                                    <option value="swasta" @selected(old('jenis_lembaga') === 'swasta')>Lembaga Swasta/Industri</option>
                                </select>
                            </div>
                            @error('jenis_lembaga')
                                <div class="field-error"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="field">
                            <label class="field-label">Bidang <span class="req">*</span></label>
                            <div class="input-wrap has-icon">
                                <i class="fas fa-briefcase input-icon"></i>
                                <input type="text" name="bidang_industri" id="f_bidang_industri" value="{{ old('bidang_industri') }}"
                                    placeholder="cth. Teknologi Informasi" class="field-input" required oninput="liveProgress()">
                            </div>
                            @error('bidang_industri')
                                <div class="field-error"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                        <div class="field" style="grid-column: 1 / -1;">
                            <label class="field-label">Alamat Kantor <span class="req">*</span></label>
                            <div class="input-wrap has-icon">
                                <i class="fas fa-location-dot input-icon"></i>
                                <input type="text" name="alamat_industri" id="f_alamat_industri" value="{{ old('alamat_industri') }}"
                                    placeholder="cth. Jl. Merdeka No. 10" class="field-input" required oninput="liveProgress()">
                            </div>
                            @error('alamat_industri')
                                <div class="field-error"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>

                    <div class="grid-2">
                        <div class="field">
                            <label class="field-label">Provinsi <span class="req">*</span></label>
                            <div class="input-wrap has-icon">
                                <i class="fas fa-map input-icon"></i>
                                <select name="provinsi" id="f_provinsi" class="field-input" required
                                    data-old="{{ old('provinsi') }}" onchange="pilihProvinsi(); liveProgress()">
                                    <option value="">Memuat daftar provinsi…</option>
                                </select>
                            </div>
                        </div>

                        <div class="field">
                            <label class="field-label">Kota/Kabupaten <span class="req">*</span></label>
                            <div class="input-wrap has-icon">
                                <i class="fas fa-flag input-icon"></i>
                                <select name="kota_kabupaten" id="f_kota_kabupaten" class="field-input" required disabled
                                    data-old="{{ old('kota_kabupaten') }}" onchange="liveProgress()">
                                    <option value="">Pilih provinsi dulu</option>
                                </select>
                            </div>
                            @error('kota_kabupaten')
                                <div class="field-error"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="field">
                            <label class="field-label">Zona Waktu <span class="req">*</span> <span id="zonaOtomatis" style="font-weight:500;color:#16a34a;display:none;">· otomatis dari provinsi</span></label>
                            <div class="input-wrap has-icon">
                                <i class="fas fa-clock input-icon"></i>
                                <select name="zona_waktu" id="f_zona_waktu" class="field-input" required onchange="liveProgress()">
                                    @foreach(\App\Models\Tenant::ZONA_WAKTU as $tz => $label)
                                        <option value="{{ $tz }}" @selected(old('zona_waktu', 'Asia/Makassar') === $tz)>{{ $label }} ({{ $tz }})</option>
                                    @endforeach
                                </select>
                            </div>
                            @error('zona_waktu')
                                <div class="field-error"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="field">
                            <label class="field-label">Email Kantor <span class="req">*</span></label>
                            <div class="input-wrap has-icon">
                                <i class="fas fa-envelope input-icon"></i>
                                <input type="email" name="email_industri" id="f_email_industri" value="{{ old('email_industri') }}"
                                    placeholder="info@perusahaan.com" class="field-input" required oninput="liveProgress()">
                            </div>
                            @error('email_industri')
                                <div class="field-error"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="field">
                            <label class="field-label">Telepon Kantor <span class="req">*</span></label>
                            <div class="input-wrap has-icon">
                                <i class="fas fa-phone input-icon"></i>
                                <input type="tel" name="nomor_telepon_industri" id="f_nomor_telepon_industri" value="{{ old('nomor_telepon_industri') }}"
                                    placeholder="cth. 0411-123456" class="field-input" required oninput="liveProgress()">
                            </div>
                            @error('nomor_telepon_industri')
                                <div class="field-error"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="field">
                            <label class="field-label">NIB</label>
                            <div class="input-wrap has-icon">
                                <i class="fas fa-id-card input-icon"></i>
                                <input type="text" name="nib" id="f_nib" value="{{ old('nib') }}"
                                    placeholder="Nomor Induk Berusaha (opsional)" class="field-input" oninput="liveProgress()">
                            </div>
                            @error('nib')
                                <div class="field-error"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="info-hint">
                        <i class="fas fa-circle-info"></i>
                        Zona waktu dipakai untuk jam absensi peserta di kantor Anda. Data kantor bisa diubah lagi lewat menu Profil setelah login.
                    </div>

                </div>
            </div>

            {{-- ── Section 3: Keamanan ── --}}
            <div class="section-card">
                <div class="section-header" onclick="toggleSection('s2')">
                    <div class="section-icon violet"><i class="fas fa-shield-halved"></i></div>
                    <div>
                        <h2>Keamanan & Status</h2>
                        <p>Pengaturan password dan peran pengguna</p>
                    </div>
                    <i class="fas fa-chevron-down chevron open" id="s2-chev"></i>
                </div>
                <div class="section-body" id="s2-body">

                    <div class="info-hint">
                        <i class="fas fa-circle-info"></i>
                        Gunakan kombinasi huruf besar, angka, dan simbol untuk password yang lebih aman. Minimal 8 karakter.
                    </div>

                    <div class="grid-2">
                        <div class="field">
                            <label class="field-label">Password <span class="req">*</span></label>
                            <div class="input-wrap pw-wrap">
                                <input type="password" name="password" id="f_password"
                                    placeholder="Minimal 8 karakter"
                                    class="field-input" required
                                    oninput="checkStrength(this.value); liveProgress()">
                                <button type="button" class="eye-toggle" onclick="togglePw()" aria-label="Tampilkan/sembunyikan password">
                                    <i class="fas fa-eye" id="eyeIcon"></i>
                                </button>
                            </div>
                            <div class="strength-bar">
                                <div class="strength-fill" id="strengthFill"></div>
                            </div>
                            <div class="strength-hint" id="strengthHint" style="color:#94a3b8;"></div>
                            <ul class="req-list">
                                <li id="r-len"><i class="fas fa-circle-dot"></i> Min. 8 karakter</li>
                                <li id="r-upper"><i class="fas fa-circle-dot"></i> Huruf besar</li>
                                <li id="r-num"><i class="fas fa-circle-dot"></i> Angka</li>
                                <li id="r-sym"><i class="fas fa-circle-dot"></i> Simbol</li>
                            </ul>
                            @error('password')
                                <div class="field-error"><i class="fas fa-triangle-exclamation"></i>{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="field">
                            <label class="field-label">Role</label>
                            <div class="role-display">
                                <i class="fas fa-shield-check" style="font-size:18px;color:#4f46e5;"></i>
                                <span style="font-size:14px;color:#374151;font-weight:600;">Admin Industri</span>
                                <span class="role-badge">Default</span>
                            </div>
                            <input type="hidden" name="role" value="Admin Industri">
                        </div>
                    </div>

                </div>

                {{-- ── Footer inside last card ── --}}
                <div class="form-footer">
                    <a href="{{ route('landing') }}" class="btn-back">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-floppy-disk"></i> Simpan Data
                    </button>
                </div>
            </div>

        </form>
    </div>
</div>

<script>
    // ── Provinsi → kota/kabupaten & zona waktu ────────────────────
    // Data: public/data/wilayah-indonesia.json (Kepmendagri 2025). Zona waktu di Indonesia mengikuti provinsi.
    let WILAYAH = [];
    fetch('{{ asset('data/wilayah-indonesia.json') }}')
        .then(r => r.json())
        .then(data => {
            WILAYAH = data.provinsi;
            const sel = document.getElementById('f_provinsi');
            sel.innerHTML = '<option value="">Pilih provinsi</option>' +
                WILAYAH.map(p => `<option value="${p.nama}">${p.nama}</option>`).join('');
            if (sel.dataset.old) { sel.value = sel.dataset.old; pilihProvinsi(true); }
        })
        .catch(() => {
            document.getElementById('f_provinsi').innerHTML = '<option value="">Gagal memuat, muat ulang halaman</option>';
        });

    function pilihProvinsi(pulihkan = false) {
        const prov = WILAYAH.find(p => p.nama === document.getElementById('f_provinsi').value);
        const kota = document.getElementById('f_kota_kabupaten');
        kota.innerHTML = prov
            ? '<option value="">Pilih kota/kabupaten</option>' + prov.kota.map(k => `<option value="${k}">${k}</option>`).join('')
            : '<option value="">Pilih provinsi dulu</option>';
        kota.disabled = !prov;
        if (pulihkan && kota.dataset.old) kota.value = kota.dataset.old;
        if (prov) {
            document.getElementById('f_zona_waktu').value = prov.zona;
            document.getElementById('zonaOtomatis').style.display = 'inline';
        }
    }

    // ── Toggle section collapse ────────────────────────────────────
    function toggleSection(id) {
        const body = document.getElementById(id + '-body');
        const chev = document.getElementById(id + '-chev');
        const isOpen = !body.classList.contains('collapsed');
        body.classList.toggle('collapsed', isOpen);
        chev.classList.toggle('open', !isOpen);
    }

    // ── Password visibility ────────────────────────────────────────
    function togglePw() {
        const pw = document.getElementById('f_password');
        const icon = document.getElementById('eyeIcon');
        pw.type = pw.type === 'password' ? 'text' : 'password';
        icon.className = pw.type === 'text' ? 'fas fa-eye-slash' : 'fas fa-eye';
    }

    // ── Password strength ──────────────────────────────────────────
    function checkStrength(val) {
        const rules = {
            'r-len':   val.length >= 8,
            'r-upper': /[A-Z]/.test(val),
            'r-num':   /[0-9]/.test(val),
            'r-sym':   /[^A-Za-z0-9]/.test(val),
        };
        let score = Object.values(rules).filter(Boolean).length;
        Object.entries(rules).forEach(([id, met]) => {
            const el = document.getElementById(id);
            el.classList.toggle('met', met);
            el.querySelector('i').className = met ? 'fas fa-circle-check' : 'fas fa-circle-dot';
        });
        const configs = [
            { pct:'0%',   color:'transparent', label:'',             textColor:'#94a3b8' },
            { pct:'25%',  color:'#ef4444',     label:'Lemah',        textColor:'#dc2626' },
            { pct:'50%',  color:'#f59e0b',     label:'Cukup',        textColor:'#b45309' },
            { pct:'75%',  color:'#3b82f6',     label:'Kuat',         textColor:'#1d4ed8' },
            { pct:'100%', color:'#16a34a',     label:'Sangat kuat',  textColor:'#15803d' },
        ];
        const cfg = configs[score];
        document.getElementById('strengthFill').style.cssText = `width:${cfg.pct};background:${cfg.color}`;
        const hint = document.getElementById('strengthHint');
        hint.textContent = val.length ? cfg.label : '';
        hint.style.color = cfg.textColor;
    }

    // ── Live step progress ─────────────────────────────────────────
    function liveProgress() {
        const s1ok = document.getElementById('f_nama').value.trim()
                  && document.getElementById('f_email').value.trim();
        const s2ok = ['nama_industri', 'jenis_lembaga', 'bidang_industri', 'alamat_industri', 'provinsi', 'kota_kabupaten', 'email_industri', 'nomor_telepon_industri']
            .every(id => document.getElementById('f_' + id).value.trim());
        const s3ok = document.getElementById('f_password').value.length >= 8;
        setStep(1, !!s1ok);
        setStep(2, !!s2ok);
        setStep(3, !!s3ok);
        if (!s1ok) activate(1);
        else if (!s2ok) activate(2);
        else if (!s3ok) activate(3);
    }

    function setStep(n, done) {
        const dot = document.getElementById('sd' + n);
        const lbl = document.getElementById('sl' + n);
        dot.classList.remove('active', 'done');
        lbl.classList.remove('active', 'done');
        if (done) {
            dot.classList.add('done');
            dot.innerHTML = '<i class="fas fa-check" style="font-size:12px;"></i>';
            lbl.classList.add('done');
        } else {
            dot.textContent = n;
        }
        if (n < 3) {
            document.getElementById('line' + n).classList.toggle('done', done);
        }
    }

    function activate(n) {
        const dot = document.getElementById('sd' + n);
        const lbl = document.getElementById('sl' + n);
        if (!dot.classList.contains('done')) {
            dot.classList.add('active');
            lbl.classList.add('active');
        }
    }
</script>
</body>
</html>