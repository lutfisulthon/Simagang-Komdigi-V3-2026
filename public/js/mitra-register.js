/* Perilaku bersama halaman pendaftaran mitra (industri & pendidikan) dan halaman masuk (kolom password-nya opsional): transisi keluar, tampil/sembunyi password,
   kekuatan & kecocokan password, validasi sisi klien, dan status "Memproses...". Markup: lihat register_akun / daftarInstitusi. */
(function () {
    'use strict';
    const form = document.getElementById('mainForm');
    if (!form) return;
    const $ = (id) => document.getElementById(id);
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');

    // ── Transisi keluar: kartu meluncur ke kiri dulu, baru pindah halaman ──
    document.querySelectorAll('a[data-leave]').forEach((a) => {
        a.addEventListener('click', (e) => {
            if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || a.target === '_blank' || reduce.matches) return;
            e.preventDefault();
            document.body.classList.add('is-leaving');
            setTimeout(() => { window.location.href = a.href; }, 380);
        });
    });
    window.addEventListener('pageshow', (e) => { if (e.persisted) document.body.classList.remove('is-leaving'); });

    // ── Ilustrasi panel: bergeser sedikit mengikuti kursor (hanya mouse, bukan sentuh) ──
    const art = document.querySelector('.rg-art'), brand = document.querySelector('.rg-brand');
    if (art && brand && window.matchMedia('(pointer: fine)').matches && !reduce.matches) {
        brand.addEventListener('pointermove', (e) => {
            const r = brand.getBoundingClientRect();
            art.style.setProperty('--px', ((e.clientX - r.left) / r.width - .5) * 14 + 'px');
            art.style.setProperty('--py', ((e.clientY - r.top) / r.height - .5) * 10 + 'px');
        });
        brand.addEventListener('pointerleave', () => { art.style.setProperty('--px', '0px'); art.style.setProperty('--py', '0px'); });
    }

    // ── Tampilkan / sembunyikan password (ikon = keadaan sekarang: mata terbuka berarti password terlihat) ──
    document.querySelectorAll('[data-eye]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = $(btn.dataset.eye);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.querySelector('i').className = show ? 'fas fa-eye' : 'fas fa-eye-slash';
        });
    });

    // ── Kekuatan password: wajib (min. 8, huruf, angka) sesuai aturan server; huruf besar & simbol hanya menambah kekuatan ──
    const pw = $('f_password'), pw2 = $('f_password2');
    const levels = [
        { w: '0%',   c: 'transparent', t: '',            k: '#94a3b8' },
        { w: '25%',  c: '#ef4444',     t: 'Lemah',       k: '#dc2626' },
        { w: '50%',  c: '#f59e0b',     t: 'Cukup',       k: '#b45309' },
        { w: '75%',  c: '#3b82f6',     t: 'Kuat',        k: '#1d4ed8' },
        { w: '100%', c: '#16a34a',     t: 'Sangat kuat', k: '#15803d' },
    ];
    function checkStrength() {
        const v = pw.value;
        const r = { 'r-len': v.length >= 8, 'r-letter': /[A-Za-z]/.test(v), 'r-num': /[0-9]/.test(v), 'r-upper': /[A-Z]/.test(v), 'r-sym': /[^A-Za-z0-9]/.test(v) };
        Object.entries(r).forEach(([id, ok]) => {
            const li = $(id); if (!li) return;
            li.classList.toggle('met', ok);
            li.querySelector('i').className = ok ? 'fas fa-circle-check' : 'fas fa-circle-dot';
        });
        const base = r['r-len'] && r['r-letter'] && r['r-num'];
        const score = v ? (base ? 2 : 1) + (base && r['r-upper'] ? 1 : 0) + (base && r['r-sym'] ? 1 : 0) : 0;
        const lv = levels[Math.min(score, 4)];
        $('strengthFill').style.cssText = 'width:' + lv.w + ';background:' + lv.c;
        const h = $('strengthHint'); h.textContent = lv.t; h.style.color = lv.k;
        checkMatch();
        return base;
    }
    function checkMatch() {
        const h = $('matchHint');
        if (!pw2.value) { h.textContent = ''; h.className = 'rg-help'; return false; }
        const ok = pw.value === pw2.value;
        h.textContent = ok ? 'Password cocok.' : 'Password belum sama.';
        h.className = 'rg-help ' + (ok ? 'ok' : 'bad');
        return ok;
    }
    if (pw) pw.addEventListener('input', checkStrength);
    if (pw2) pw2.addEventListener('input', checkMatch);
    form.addEventListener('input', (e) => { if (e.target.classList && e.target.classList.contains('is-invalid')) e.target.classList.remove('is-invalid'); });
    form.addEventListener('change', (e) => { const g = e.target.closest && e.target.closest('[data-req-group]'); if (g) g.classList.remove('is-invalid'); });

    // ── Validasi sisi klien: per langkah (tombol Lanjut) dan menyeluruh (kirim) ──
    function validate(scope) {
        const bad = [];
        scope.querySelectorAll('[data-req]').forEach((el) => {
            const v = el.value.trim();
            let ok = v !== '';
            if (ok && el.type === 'email') ok = /^\S+@\S+\.\S+$/.test(v);
            if (el === pw) ok = checkStrength();
            if (el === pw2) ok = pw2.value !== '' && pw.value === pw2.value;
            el.classList.toggle('is-invalid', !ok);
            if (!ok) bad.push(el);
        });
        scope.querySelectorAll('[data-req-group]').forEach((g) => {
            const ok = !!g.querySelector('input:checked');
            g.classList.toggle('is-invalid', !ok);
            if (!ok) bad.push(g);
        });
        bad.sort((a, b) => (a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1));
        if (pw && pw2 && pw2.value && pw2.value !== pw.value) { const h = $('matchHint'); h.textContent = 'Password belum sama.'; h.className = 'rg-help bad'; }
        return bad;
    }
    const focusEl = (el) => (el.matches('input, select') ? el : el.querySelector('input')).focus({ preventScroll: false });

    // ── Formulir bertahap: satu langkah per layar, berganti dengan efek pop ──
    const panes = [...form.querySelectorAll('.rg-pane')];
    const steps = [...document.querySelectorAll('.rg-stepper li')];
    const prevBtn = $('prevBtn'), nextBtn = $('nextBtn'), submitBtn = $('submitBtn');
    let cur = 0;
    function show(n, focus) {
        cur = Math.max(0, Math.min(n, panes.length - 1));
        panes.forEach((pn, i) => {
            pn.classList.remove('is-active');
            if (i === cur) { void pn.offsetWidth; pn.classList.add('is-active'); }
        });
        steps.forEach((li, i) => {
            li.classList.toggle('is-active', i === cur);
            li.classList.toggle('is-done', i < cur);
            li.querySelector('b').innerHTML = i < cur ? '<i class="fas fa-check"></i>' : String(i + 1);
            li.setAttribute('aria-current', i === cur ? 'step' : 'false');
        });
        const bar = document.querySelector('.rg-stepper'); if (bar) bar.style.setProperty('--p', panes.length > 1 ? (cur / (panes.length - 1)) : 0);
        prevBtn.hidden = cur === 0;
        nextBtn.hidden = cur === panes.length - 1;
        submitBtn.hidden = cur !== panes.length - 1;
        if (focus) setTimeout(() => { const f = panes[cur].querySelector('input:not([type=radio]):not([tabindex="-1"])'); if (f) f.focus({ preventScroll: true }); }, 260);
    }
    function next() {
        const bad = validate(panes[cur]);
        if (bad.length) { focusEl(bad[0]); shake(panes[cur]); return; }
        show(cur + 1, true);
    }
    function shake(el) { el.classList.remove('is-shake'); void el.offsetWidth; el.classList.add('is-shake'); }
    if (panes.length) {
        nextBtn.addEventListener('click', next);
        prevBtn.addEventListener('click', () => show(cur - 1, true));
        steps.forEach((li, i) => li.addEventListener('click', () => { if (i < cur) show(i, true); }));
        // Enter di langkah awal = Lanjut, bukan kirim
        form.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && cur < panes.length - 1 && e.target.matches('input')) { e.preventDefault(); next(); }
        });
        // kesalahan dari server: langsung buka langkah yang bermasalah
        const firstErr = panes.findIndex((pn) => pn.querySelector('.is-invalid, .rg-err'));
        show(firstErr > -1 ? firstErr : 0, false);
    }

    // ── Kirim: cek semua langkah, lompat ke langkah yang salah, cegah klik ganda ──
    form.addEventListener('submit', (e) => {
        const bad = validate(form);
        if (bad.length) {
            e.preventDefault();
            if (panes.length) { const idx = panes.findIndex((pn) => pn.contains(bad[0])); if (idx !== cur) show(idx, false); }
            focusEl(bad[0]);
            return;
        }
        submitBtn.disabled = true; submitBtn.querySelector('i').className = 'fas fa-spinner fa-spin'; submitBtn.querySelector('span').textContent = 'Memproses...';
    });
    if (pw && pw.value) checkStrength();
})();
