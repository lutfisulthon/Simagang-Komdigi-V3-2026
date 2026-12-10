{{--
    Posisi gulir menu sidebar tetap di tempat saat pindah halaman (tiap klik menu memuat ulang halaman).
    Disisipkan tepat setelah </aside> supaya posisi dipulihkan sebelum halaman tampil (tanpa loncatan).
    Drawer mobile memanggil window.keepSidebarScroll() saat dibuka, karena elemen tersembunyi tidak bisa digulir.
--}}
<script>
    window.keepSidebarScroll = function (nav) {
        if (!nav || !nav.clientHeight) return;
        var key = 'sidebar-scroll';
        try {
            var saved = sessionStorage.getItem(key);
            if (saved !== null) nav.scrollTop = Number(saved);
        } catch (e) {}

        // Menu aktif harus tetap terlihat, mis. bila halaman dibuka dari tautan di luar sidebar.
        var active = nav.querySelector('.sb-link.is-active');
        if (active) {
            var box = nav.getBoundingClientRect(), item = active.getBoundingClientRect();
            if (item.top < box.top) nav.scrollTop -= box.top - item.top + 8;
            else if (item.bottom > box.bottom) nav.scrollTop += item.bottom - box.bottom + 8;
        }

        if (!nav.dataset.scrollKept) {
            nav.dataset.scrollKept = '1';
            nav.addEventListener('scroll', function () {
                try { sessionStorage.setItem(key, nav.scrollTop); } catch (e) {}
            }, { passive: true });
        }
    };
    window.keepSidebarScroll(document.querySelector('#sidebar nav'));
</script>
