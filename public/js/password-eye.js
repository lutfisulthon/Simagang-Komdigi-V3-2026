/* Tombol mata di setiap isian password. Isian yang sudah punya tombol sendiri dilewati.
   Ikon menunjukkan keadaan sekarang: mata terbuka berarti password terlihat. */
(function () {
    function pasang(input) {
        const induk = input.parentElement;
        if (!induk || induk.classList.contains('pw-eye') || induk.querySelector('button .fa-eye, button .fa-eye-slash, button svg')) return;

        const bungkus = document.createElement('div');
        bungkus.className = 'pw-eye';
        induk.insertBefore(bungkus, input);

        const tombol = document.createElement('button');
        tombol.type = 'button';
        const ikon = document.createElement('i');
        ikon.setAttribute('aria-hidden', 'true');
        tombol.append(ikon);
        bungkus.append(input, tombol);

        function perbarui() {
            const terlihat = input.type === 'text';
            const label = terlihat ? 'Sembunyikan password' : 'Lihat password';
            ikon.className = 'fas ' + (terlihat ? 'fa-eye' : 'fa-eye-slash');
            tombol.title = label;
            tombol.setAttribute('aria-label', label);
        }

        tombol.addEventListener('click', function () {
            input.type = input.type === 'password' ? 'text' : 'password';
            perbarui();
        });
        // Dikirim sebagai isian password lagi, supaya browser tidak menyimpannya sebagai riwayat teks.
        if (input.form) input.form.addEventListener('submit', function () { input.type = 'password'; perbarui(); });
        perbarui();
    }

    function mulai() { document.querySelectorAll('input[type="password"]').forEach(pasang); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', mulai); else mulai();
})();
