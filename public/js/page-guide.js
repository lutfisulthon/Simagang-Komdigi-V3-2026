/*
 * Panduan penggunaan per halaman (semua peran). Berkas ini kecil dan dimuat di semua halaman setelah login; sisanya baru diunduh
 * saat Panduan dipakai:
 *   page-guide-ui.js      panel Panduan + penjalan tutorial (Driver.js)
 *   page-guide-tours.js   isi tutorial tiap halaman menu sidebar (data, per peran)
 *   css/page-guide.css    gaya panel;  css/workspace-tour.css + vendor/driverjs  gaya kartu tutorial
 *
 * Dipakai dari:
 *   - tombol "Panduan" dan "Manual" di sidebar, serta barisnya di panel ikon gerigi (top bar): PageGuide.open() / PageGuide.juknis()
 *   - tautan "?tutorial=1" (dari daftar "Tutorial halaman lain" di panel): tutorial halaman itu langsung berjalan saat halaman siap.
 *   - peran tanpa Workspace (AUTO_ROLES, kini industri): tutorial halaman muncul sendiri saat pertama kali dibuka, dan saklar
 *     "Tutorial otomatis" di panel gerigi mengaturnya (Workspace punya mekanisme sendiri di workspace/tour.js, kuncinya sama).
 * Konfigurasi dari layout: window.PageGuideConfig = { role, roleLabel, userId }.
 */
(function () {
    'use strict';

    const SELF = document.currentScript ? document.currentScript.src : '';
    const base = SELF ? new URL('./', SELF).href : '/js/';
    const search = SELF ? new URL(SELF).search : '';
    const cssUrl = SELF ? new URL('../css/page-guide.css' + search, SELF).href : '/css/page-guide.css';

    const cfg = window.PageGuideConfig || {};
    const AUTO_ROLES = ['industri'];
    const autoRole = AUTO_ROLES.includes(cfg.role);

    // Preferensi tutorial otomatis, per akun di browser. Kunci sama dengan Workspace (workspace/tour.js) supaya satu akun satu pilihan.
    const SKIPS_BEFORE_ASK = 2;
    const PREF_KEY = 'ws-tour-prefs:' + (cfg.userId || 'anon');
    const prefs = {
        read() { try { return JSON.parse(localStorage.getItem(PREF_KEY)) || {}; } catch (_) { return {}; } },
        write(d) { try { localStorage.setItem(PREF_KEY, JSON.stringify(d)); } catch (_) { /* penyimpanan tidak tersedia */ } },
        get auto() { return this.read().auto !== false; },
        setAuto(on) { const d = this.read(); d.auto = !!on; this.write(d); syncSwitch(); },
        // Satu "Lewati" dihitung. true bila saatnya menawarkan mematikan (sekali saja).
        countSkip() {
            const d = this.read();
            d.skips = (d.skips || 0) + 1;
            const ask = this.auto && !d.asked && d.skips >= SKIPS_BEFORE_ASK;
            if (ask) d.asked = true;
            this.write(d);
            return ask;
        },
    };
    const disabledByFlag = () => { try { return localStorage.getItem('ws-tour-disabled') === '1'; } catch (_) { return false; } };

    function syncSwitch() {
        if (!autoRole) return;
        document.querySelectorAll('[data-tour-row]').forEach((row) => {
            row.hidden = false;
            const sw = row.querySelector('[data-tour-switch]');
            if (sw) sw.setAttribute('aria-checked', prefs.auto ? 'true' : 'false');
        });
    }

    let loading = null;

    function addScript(src) {
        return new Promise((resolve) => {
            const s = document.createElement('script');
            s.src = src + search;
            s.onload = () => resolve(true);
            s.onerror = () => resolve(false);
            document.head.appendChild(s);
        });
    }

    // Muat panel + data tutorial sekali saja.
    function load() {
        if (window.PageGuideUI) return Promise.resolve(window.PageGuideUI);
        if (!loading) {
            loading = (async () => {
                const link = document.createElement('link');
                link.rel = 'stylesheet';
                link.href = cssUrl;
                document.head.appendChild(link);
                const ok = (await addScript(base + 'page-guide-tours.js')) && (await addScript(base + 'page-guide-ui.js'));
                if (!ok) loading = null;
                return ok ? window.PageGuideUI : null;
            })();
        }
        return loading;
    }

    // Di HP menu ada di dalam laci: tutup lebih dulu supaya panel tidak tertutup lapisan laci.
    function closeDrawer() {
        const drawer = document.getElementById('mobile-sidebar');
        const close = document.getElementById('mobile-close-button');
        if (drawer && close && !drawer.classList.contains('hidden')) close.click();
    }

    window.PageGuide = {
        prefs,
        open() { closeDrawer(); return load().then((ui) => { if (ui) ui.open(); return !!ui; }); },
        start(opts) { return load().then((ui) => (ui ? ui.start(opts || {}) : false)); },
        load,
        // Pratinjau Buku Manual (PDF) + tombol Unduh; skrip pratinjau baru diunduh saat dipakai.
        juknis() {
            closeDrawer();
            if (window.JuknisViewer) { window.JuknisViewer.open(); return Promise.resolve(true); }
            return addScript(base + 'juknis-viewer.js').then((ok) => { if (ok && window.JuknisViewer) window.JuknisViewer.open(); return ok; });
        },
    };

    // Panduan & Buku Manual ada di panel ikon gerigi (components/theme-menu, atribut [data-guide-link]). Barisnya baru
    // ditampilkan setelah berkas ini termuat, supaya tombolnya tidak pernah tampil tanpa fungsi.
    const showGuideLinks = () => document.querySelectorAll('[data-guide-links]').forEach((el) => { el.hidden = false; });
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', showGuideLinks);
    else showGuideLinks();

    document.addEventListener('click', (e) => {
        const link = e.target.closest && e.target.closest('[data-guide-link]');
        if (!link) return;
        e.preventDefault();
        // tutup panel gerigi lebih dulu
        const menu = link.closest('[data-theme-menu]');
        if (menu) {
            const panel = menu.querySelector('.sm-theme__panel');
            const trigger = menu.querySelector('[data-theme-trigger]');
            if (panel) panel.hidden = true;
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        }
        if (link.getAttribute('data-guide-link') === 'manual') window.PageGuide.juknis();
        else window.PageGuide.open();
    });

    if (autoRole) {
        const initSwitch = () => syncSwitch();
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initSwitch); else initSwitch();
        document.addEventListener('click', (e) => {
            const sw = e.target.closest && e.target.closest('[data-tour-switch]');
            if (!sw) return;
            const next = !prefs.auto;
            prefs.setAuto(next);
            const note = next ? 'Tutorial otomatis dinyalakan.' : 'Tutorial otomatis dimatikan. Nyalakan lagi lewat ikon gerigi, atau buka Panduan kapan saja.';
            load().then((ui) => { if (ui && ui.notify) ui.notify(note); });
        });
    }

    // Tunggu halaman siap (splash selesai, mode gelap selesai dipindai) sebelum menyorot.
    function whenReady(fn) {
        const t0 = Date.now();
        const tick = () => {
            const root = document.documentElement;
            const dark = root.getAttribute('data-theme') === 'dark';
            const ready = document.readyState === 'complete' && (!dark || root.hasAttribute('data-dm-ready')) && !root.classList.contains('sm-splash-on');
            if (ready || Date.now() - t0 > 6000) setTimeout(fn, 700);
            else setTimeout(tick, 250);
        };
        tick();
    }

    // Kunjungan pertama ke halaman bertutorial: tampilkan sendiri (bila belum dimatikan dan belum pernah dilihat).
    function autoStartFirstVisit() {
        if (!autoRole || disabledByFlag() || !prefs.auto) return;
        let p = window.location.pathname.replace(/\/+$/, '') || '/';
        try { const seenAll = JSON.parse(localStorage.getItem('pg-seen:' + (cfg.userId || 'anon'))) || {}; if (seenAll[p]) return; } catch (_) { /* lanjut */ }
        whenReady(() => {
            if (document.querySelector('.driver-popover, .ws-overlay')) return;
            load().then((ui) => { if (ui && ui.firstVisit) ui.firstVisit(); });
        });
    }
    if (new URLSearchParams(window.location.search).get('tutorial') !== '1') autoStartFirstVisit();

    // "?tutorial=1": mulai tutorial halaman ini begitu halaman siap (splash selesai, mode gelap selesai dipindai).
    const params = new URLSearchParams(window.location.search);
    if (params.get('tutorial') === '1') {
        params.delete('tutorial');
        const qs = params.toString();
        try { history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : '') + window.location.hash); } catch (_) { /* abaikan */ }
        const t0 = Date.now();
        const tick = () => {
            const root = document.documentElement;
            const dark = root.getAttribute('data-theme') === 'dark';
            const ready = document.readyState === 'complete' && (!dark || root.hasAttribute('data-dm-ready')) && !root.classList.contains('sm-splash-on');
            if (ready || Date.now() - t0 > 6000) setTimeout(() => window.PageGuide.start({ auto: true }), 700);
            else setTimeout(tick, 250);
        };
        tick();
    }
})();
