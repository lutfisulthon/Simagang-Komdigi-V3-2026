<?php

/*
 * Langkah verifikasi mitra, dihitung dari status + kelengkapan profil saja (backend cukup mengirim keduanya).
 * Pakai: $steps = (require resource_path('views/mitra/verifikasi/_steps.php'))($approval);
 * Hasil: [['label', 'hint', 'state' => done|now|wait|fail|todo], ...]
 */
return function (array $a): array {
    $s = $a['status'];
    $full = ($a['completion']['percent'] ?? 0) >= 100;
    $sent = in_array($s, ['menunggu', 'disetujui', 'ditolak'], true);

    return [
        ['label' => 'Akun dibuat', 'hint' => 'Selesai', 'state' => 'done'],
        ['label' => 'Lengkapi profil', 'hint' => ($a['completion']['percent'] ?? 0) . '%',
            'state' => ($full || $sent) ? 'done' : 'now'],
        ['label' => 'Ajukan verifikasi', 'hint' => $sent ? 'Terkirim' : 'Belum',
            'state' => $sent ? 'done' : ($full ? 'now' : 'todo')],
        ['label' => 'Ditinjau admin', 'hint' => ['menunggu' => 'Sedang ditinjau', 'ditolak' => 'Ditolak', 'disetujui' => 'Selesai'][$s] ?? '1–3 hari kerja',
            'state' => ['menunggu' => 'wait', 'ditolak' => 'fail', 'disetujui' => 'done'][$s] ?? 'todo'],
        ['label' => 'Akun aktif', 'hint' => $s === 'disetujui' ? 'Semua menu terbuka' : 'Menu terbuka',
            'state' => $s === 'disetujui' ? 'done' : 'todo'],
    ];
};
