{{--
    Footer tabel: info rentang data + tombol nomor halaman [1][2][3]. Selalu tampil (walau cuma satu halaman).
    Tautannya ke halaman yang sama, jadi ikut diperbarui lewat AJAX (public/js/live-filter-ajax.js).
    Param: $paginator (LengthAwarePaginator), $label (mis. "anak magang aktif").
--}}
@php
    $cur = $paginator->currentPage();
    $last = $paginator->lastPage();
    // jendela halaman: 1 … (cur-1) cur (cur+1) … last
    $pages = collect([1, $last, $cur - 1, $cur, $cur + 1])
        ->filter(fn ($p) => $p >= 1 && $p <= $last)->unique()->sort()->values();
@endphp
    <div class="pager" role="navigation" aria-label="Halaman {{ $label }}">
        <p class="pager__info">
            @if ($paginator->total() > 0)
                Menampilkan <b>{{ $paginator->firstItem() }}&ndash;{{ $paginator->lastItem() }}</b> dari <b>{{ $paginator->total() }}</b> {{ $label }}
            @else
                Belum ada {{ $label }}
            @endif
        </p>

        {{-- Nomor halaman selalu tampil, walau hanya satu halaman: [‹] [1] [›] --}}
        <div class="pager__nav">
            @if ($paginator->onFirstPage())
                <span class="pager__btn is-disabled" aria-disabled="true"><i class="fas fa-chevron-left"></i></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="pager__btn" rel="prev" aria-label="Halaman sebelumnya"><i class="fas fa-chevron-left"></i></a>
            @endif

            @foreach ($pages as $i => $p)
                @if ($i > 0 && $p - $pages[$i - 1] > 1)
                    <span class="pager__gap">&hellip;</span>
                @endif
                @if ($p === $cur)
                    <span class="pager__btn is-current" aria-current="page">{{ $p }}</span>
                @else
                    <a href="{{ $paginator->url($p) }}" class="pager__btn" aria-label="Halaman {{ $p }}">{{ $p }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="pager__btn" rel="next" aria-label="Halaman berikutnya"><i class="fas fa-chevron-right"></i></a>
            @else
                <span class="pager__btn is-disabled" aria-disabled="true"><i class="fas fa-chevron-right"></i></span>
            @endif
        </div>
    </div>
