{{--
    Kartu status verifikasi di dashboard mitra (industri/institusi). Tampil selama akun belum disetujui.
    Butuh: $approval (lihat docs/approval-mitra/kontrak-frontend.md §2) dan CSS mentor-dashboard.css + mitra-approval.css.
--}}
@php
    $a = $approval;
    $s = $a['status'];
    $steps = (require resource_path('views/mitra/verifikasi/_steps.php'))($a);
    $pct = $a['completion']['percent'];
    [$label, $tone, $icon] = [
        'draf' => ['Belum diajukan', 'tone-slate', 'fa-pen-to-square'],
        'menunggu' => ['Menunggu verifikasi', 'tone-amber', 'fa-hourglass-half'],
        'ditolak' => ['Ditolak', 'tone-rose', 'fa-circle-xmark'],
    ][$s] ?? ['Disetujui', 'tone-green', 'fa-circle-check'];
    [$text, $cta, $ctaIcon] = match (true) {
        $s === 'menunggu' => ['Data Anda sedang ditinjau admin. Menu lain terbuka setelah akun <b>disetujui</b>.', 'Lihat status', 'fa-shield-halved'],
        $s === 'ditolak' => ['Pengajuan ditolak: <b>' . e($a['reason'] ?? '-') . '</b> Perbaiki profil lalu ajukan ulang.', 'Perbaiki & ajukan ulang', 'fa-rotate-right'],
        $pct < 100 => ['Lengkapi profil (<b>' . $pct . '%</b>) lalu ajukan verifikasi. Menu lain terkunci sampai akun disetujui admin.', 'Lengkapi & ajukan', 'fa-list-check'],
        default => ['Profil sudah lengkap. <b>Ajukan verifikasi</b> supaya admin bisa mengaktifkan akun Anda.', 'Ajukan verifikasi', 'fa-paper-plane'],
    };
@endphp
<div class="m-card apv apv-card">
    <div class="m-card__head">
        <div class="m-ico {{ $tone }}"><i class="fas fa-shield-halved"></i></div>
        <div style="min-width:0;">
            <h2 class="m-title">Verifikasi akun</h2>
            <p class="m-sub">Langkah {{ collect($steps)->search(fn ($x) => $x['state'] !== 'done') + 1 }} dari {{ count($steps) }}</p>
        </div>
        <span class="s-badge {{ $tone }}" style="margin-left:auto;"><i class="fas {{ $icon }}"></i> {{ $label }}</span>
    </div>
    <div class="m-card__body">
        <ol class="apv-mini" aria-hidden="true">
            @foreach ($steps as $st)
                <li class="is-{{ $st['state'] }}" title="{{ $st['label'] }}"></li>
            @endforeach
        </ol>
        <p class="apv-card__txt">{!! $text !!}</p>
        <a href="{{ route('mitra.verifikasi.show') }}" class="m-btn"><i class="fas {{ $ctaIcon }}"></i> {{ $cta }}</a>
    </div>
</div>
