/*
 * Pilihan ikon menu sidebar, diatur dari panel ikon gerigi (components/theme-menu, baris [data-navicons-row]):
 *   color (bawaan) | mono (ikon polos tanpa kotak warna) | none (tanpa ikon).
 * Pilihan disimpan di browser (localStorage 'simagang-nav-icons') dan dipasang sebagai atribut html[data-nav-icons]
 * sebelum halaman dicat oleh skrip kecil di layouts/partials/theme-head. Gayanya: public/css/app-shell.css.
 */
(function () {
    'use strict';

    var KEY = 'simagang-nav-icons';
    var root = document.documentElement;
    var MODES = ['color', 'mono', 'none'];

    function read() { try { var v = localStorage.getItem(KEY); return MODES.indexOf(v) > -1 ? v : 'color'; } catch (e) { return 'color'; } }
    function write(v) { try { localStorage.setItem(KEY, v); } catch (e) { /* penyimpanan tidak tersedia */ } }

    function apply(mode) {
        if (mode === 'color') root.removeAttribute('data-nav-icons');
        else root.setAttribute('data-nav-icons', mode);
        document.querySelectorAll('[data-navicons]').forEach(function (b) {
            b.setAttribute('aria-checked', b.getAttribute('data-navicons') === mode ? 'true' : 'false');
        });
    }

    function init() {
        var hasSidebar = !!document.querySelector('.sb-link');
        document.querySelectorAll('[data-navicons-row]').forEach(function (row) { row.hidden = !hasSidebar; });
        apply(read());
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest && e.target.closest('[data-navicons]');
        if (!btn) return;
        var mode = btn.getAttribute('data-navicons');
        write(mode);
        apply(mode);
    });

    // Sinkron antar tab browser
    window.addEventListener('storage', function (e) { if (e.key === KEY) apply(read()); });

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
