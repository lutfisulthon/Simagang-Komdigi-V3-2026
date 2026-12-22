{{--
    Approval mitra: selama akun industri/institusi belum disetujui, semua menu kecuali dashboard,
    profil, dan status verifikasi diberi tanda 'locked' (lihat nav-item). $mitraApproval dikirim
    backend/preview; bila tidak ada, menu tampil seperti biasa.
--}}
@php
    if (($mitraApproval ?? null) && $mitraApproval['locked']) {
        $navOpen = ['industri.dashboard', 'industri.profile.create', 'institusi.dashboard', 'institusi.profile.edit', 'mitra.verifikasi.show'];
        foreach ($navGroups as $g => $links) {
            foreach ($links as $i => $l) {
                if (! in_array($l['route'], $navOpen, true)) $navGroups[$g][$i]['locked'] = true;
            }
        }
    }
@endphp
@include('layouts.partials.nav-list')
