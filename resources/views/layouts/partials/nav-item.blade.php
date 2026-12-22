{{--
    Satu item menu sidebar (dipakai nav-list, mentor-nav, intern-nav; desktop dan drawer mobile).
    Variabel: $l (entri menu), $active (bool).
    Entri ber-flag 'badge' => 'chat' menampilkan lencana merah jumlah pesan belum dibaca (menu Chat Publik);
    angkanya diisi public/js/public-chat.js lewat atribut data-pc-badge dan tersembunyi saat tidak ada pesan baru.
    'count' => n menampilkan lencana angka (tanpa animasi); 'locked' => true mengunci menu (approval mitra).
--}}
@php
    // 'locked' => true: menu terkunci (akun mitra belum disetujui), mengarah ke halaman status verifikasi.
    $navLocked = ! empty($l['locked']) && \Illuminate\Support\Facades\Route::has('mitra.verifikasi.show');
@endphp
<a href="{{ $navLocked ? route('mitra.verifikasi.show') : route($l['route']) }}" data-tone="{{ $l['tone'] }}"
   class="sb-link {{ $active ? 'is-active' : '' }} {{ $navLocked ? 'is-locked' : '' }}" @if($active) aria-current="page" @endif
   @if ($navLocked) title="Terbuka setelah akun disetujui admin" @endif>
    <span class="sb-ico"><i class="fas {{ $l['icon'] }}"></i></span>
    <span>{{ $l['label'] }}</span>
    @if ($navLocked)
        <i class="fas fa-lock sb-lock" aria-label="Terkunci"></i>
    @elseif (($l['badge'] ?? null) === 'chat')
        <span class="sb-badge" data-pc-badge hidden role="status"></span>
    @elseif (! empty($l['count']))
        {{-- Jumlah antrean (mis. mitra menunggu verifikasi) --}}
        <span class="sb-badge sb-badge--calm" role="status" aria-label="{{ $l['count'] }} menunggu">{{ $l['count'] > 99 ? '99+' : $l['count'] }}</span>
    @endif
</a>
