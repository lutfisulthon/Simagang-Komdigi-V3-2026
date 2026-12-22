{{--
    Footer tabel daftar anak magang. Tautannya ke halaman yang sama, jadi ikut diperbarui lewat AJAX
    (public/js/live-filter-ajax.js). Param: $paginator (LengthAwarePaginator), $label (mis. "anak magang aktif").
--}}
<x-pager :paginator="$paginator" :label="$label" />
