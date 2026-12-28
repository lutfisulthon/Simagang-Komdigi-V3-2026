{{-- Menu sidebar industri (desktop & drawer mobile). --}}
@php
    $navGroups = [
        'Utama' => [
            ['route' => 'industri.dashboard', 'match' => ['industri.dashboard'], 'icon' => 'fa-gauge-high', 'label' => 'Dashboard Industri', 'tone' => 'blue'],
            ['route' => 'public-chat.index', 'match' => ['public-chat.*'], 'icon' => 'fa-comment-dots', 'label' => 'Chat Publik', 'tone' => 'teal', 'badge' => 'chat'],
            ['route' => 'industri.lowongan.index', 'match' => ['industri.lowongan.*'], 'icon' => 'fa-briefcase', 'label' => 'Lowongan Magang', 'tone' => 'violet'],
            ['route' => 'industri.pengajuan.index', 'match' => ['industri.pengajuan.*'], 'icon' => 'fa-file-lines', 'label' => 'Pengajuan Magang', 'tone' => 'orange'],
        ],
        'Pengelolaan' => [
            ['route' => 'industri.team.index', 'match' => ['industri.team.*'], 'icon' => 'fa-people-group', 'label' => 'Tim/Bagian', 'tone' => 'violet'],
            ['route' => 'industri.mentor.index', 'match' => ['industri.mentor.*'], 'icon' => 'fa-chalkboard-user', 'label' => 'Mentor', 'tone' => 'teal'],
            ['route' => 'industri.sharing-session.index', 'match' => ['industri.sharing-session.*'], 'icon' => 'fa-comments', 'label' => 'Sharing Session', 'tone' => 'green'],
            ['route' => 'industri.aktivitas.index', 'match' => ['industri.aktivitas.*'], 'icon' => 'fa-newspaper', 'label' => 'Aktivitas', 'tone' => 'rose'],
            ['route' => 'industri.public-chat.index', 'match' => ['industri.public-chat.*'], 'icon' => 'fa-shield-halved', 'label' => 'Moderasi Chat Publik', 'tone' => 'teal'],
            ['route' => 'industri.hari-libur.index', 'match' => ['industri.hari-libur.*'], 'icon' => 'fa-calendar-day', 'label' => 'Hari Libur', 'tone' => 'amber'],
            ['route' => 'industri.surat-balasan.edit', 'match' => ['industri.surat-balasan.*'], 'icon' => 'fa-envelope-open-text', 'label' => 'Surat Balasan', 'tone' => 'blue'],
            ['route' => 'industri.sertifikat.edit', 'match' => ['industri.sertifikat.*'], 'icon' => 'fa-certificate', 'label' => 'Template Sertifikat', 'tone' => 'amber'],
        ],
        'Monitoring' => [
            ['route' => 'industri.intern.index', 'match' => ['industri.intern.*'], 'icon' => 'fa-user-graduate', 'label' => 'Peserta Magang', 'tone' => 'teal'],
            ['route' => 'industri.monitoring.index', 'match' => ['industri.monitoring.*'], 'icon' => 'fa-chart-line', 'label' => 'Monitoring Peserta', 'tone' => 'blue'],
            ['route' => 'workspace.index', 'match' => ['workspace.*'], 'icon' => 'fa-layer-group', 'label' => 'Workspace', 'tone' => 'violet', 'needs' => 'workspace'],
            ['route' => 'industri.attendance.index', 'match' => ['industri.attendance.*'], 'icon' => 'fa-calendar-check', 'label' => 'Absensi', 'tone' => 'green'],
            ['route' => 'industri.logbook.index', 'match' => ['industri.logbook.*'], 'icon' => 'fa-book-open', 'label' => 'Logbook', 'tone' => 'amber'],
            ['route' => 'industri.microskill.index', 'match' => ['industri.microskill.*'], 'icon' => 'fa-award', 'label' => 'Mikro Skill', 'tone' => 'orange'],
            ['route' => 'industri.report.index', 'match' => ['industri.report.*'], 'icon' => 'fa-file-signature', 'label' => 'Laporan Akhir', 'tone' => 'rose'],
            ['route' => 'industri.certificates.index', 'match' => ['industri.certificates.*'], 'icon' => 'fa-certificate', 'label' => 'Sertifikat', 'tone' => 'amber'],
        ],
        'Akun' => [
            ['route' => 'industri.profile.create', 'match' => ['industri.profile.*'], 'icon' => 'fa-building', 'label' => 'Profil Perusahaan', 'tone' => 'violet'],
            ['route' => 'mitra.verifikasi.show', 'match' => ['mitra.verifikasi.*'], 'icon' => 'fa-shield-halved', 'label' => 'Status Verifikasi', 'tone' => 'teal'],
        ],
    ];
@endphp
@include('layouts.partials.nav-lock-mitra')
