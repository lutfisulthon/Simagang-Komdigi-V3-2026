<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.partials.theme-head')
    <title>{{ $sharingSession->title ?? 'Detail Sharing Session' }} - Simagang</title>

    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/fa-subset.css') }}?v={{ @filemtime(public_path('vendor/fontawesome/fa-subset.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}?v={{ @filemtime(public_path('css/fonts.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/fonts-poppins.css') }}?v={{ @filemtime(public_path('css/fonts-poppins.css')) }}">

    <link rel="icon" type="image/png" href="{{ url('storage/vendor/icon-komdigi.png') }}">

    <link rel="stylesheet" href="{{ asset('css/pages/sharing-session-detail.css') }}?v={{ @filemtime(public_path('css/pages/sharing-session-detail.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}?v={{ @filemtime(public_path('css/tailwind.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/confirm-dialog.css') }}?v={{ @filemtime(public_path('css/confirm-dialog.css')) }}">
    <script defer src="{{ asset('js/confirm-dialog.js') }}?v={{ @filemtime(public_path('js/confirm-dialog.js')) }}"></script>
</head>

<body class="detail-bg min-h-screen">

    {{-- Navbar sederhana --}}
    <header class="sticky top-0 z-40 bg-white/90 backdrop-blur-xl border-b border-blue-100">
        <div class="max-w-7xl mx-auto px-6 h-[72px] flex items-center justify-between">
            <a href="{{ route('landing') }}" class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-blue-50 border border-blue-100 flex items-center justify-center">
                    <img src="{{ url('storage/vendor/logo_komdigi.png') }}"
                         alt="Komdigi"
                         class="w-7 h-7 object-contain">
                </div>

                <div>
                    <div class="font-extrabold text-lg leading-none">
                        <span class="text-red-700">SI</span><span class="text-blue-700">MA</span><span class="text-cyan-500">GA</span><span class="text-yellow-500">NG</span>
                    </div>
                    <div class="text-[10px] text-gray-400 mt-1">
                        Sistem Manajemen Magang
                    </div>
                </div>
            </a>

            <div class="flex items-center gap-3">
                <a href="{{ route('landing') }}#sharing-session"
                   class="hidden sm:inline-flex items-center gap-2 px-4 py-2 rounded-full bg-blue-50 text-blue-700 font-semibold text-sm hover:bg-blue-100 transition">
                    <i class="fas fa-arrow-left text-xs"></i>
                    Kembali
                </a>

                <a href="{{ route('login') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-blue-600 text-white font-semibold text-sm shadow-lg shadow-blue-500/20 hover:bg-blue-700 transition">
                    <i class="fas fa-sign-in-alt text-xs"></i>
                    Login
                </a>
            </div>
        </div>
    </header>

    <main>
        {{-- Hero Detail --}}
        <section class="relative overflow-hidden">
            <div class="max-w-7xl mx-auto px-6 py-12 md:py-16">

                <div class="grid grid-cols-1 lg:grid-cols-[1.2fr_.8fr] gap-8 items-stretch">

                    {{-- Foto besar --}}
                    <div class="relative rounded-[34px] overflow-hidden min-h-[430px] md:min-h-[560px] shadow-2xl bg-blue-900">
                        @if($sharingSession->documentation_photo_url)
                            <img src="{{ $sharingSession->documentation_photo_url }}"
                                 alt="{{ $sharingSession->title ?? 'Sharing Session' }}"
                                 class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full bg-gradient-to-br from-blue-800 via-indigo-700 to-slate-950 flex flex-col items-center justify-center text-white">
                                <div class="w-28 h-28 rounded-3xl bg-white/15 flex items-center justify-center mb-5">
                                    <i class="fas fa-comments text-6xl"></i>
                                </div>

                                <p class="text-3xl font-bold">
                                    Sharing Session
                                </p>

                                <p class="text-sm text-blue-100 mt-2">
                                    Dokumentasi belum tersedia
                                </p>
                            </div>
                        @endif

                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/95 via-slate-950/30 to-transparent"></div>

                        <div class="absolute left-0 right-0 bottom-0 p-7 md:p-10 text-white">
                            <span class="inline-flex items-center px-4 py-2 rounded-full bg-cyan-400 text-slate-950 text-xs font-extrabold uppercase mb-4">
                                Detail Sharing Session
                            </span>

                            <h1 class="text-3xl md:text-5xl font-extrabold leading-tight max-w-3xl">
                                {{ $sharingSession->title ?? 'Materi Belum Diisi' }}
                            </h1>

                            <div class="flex flex-wrap gap-4 mt-5 text-sm text-white/90">
                                <span>
                                    <i class="fas fa-calendar-alt mr-2"></i>
                                    {{ $sharingSession->session_date->format('d M Y') }}
                                </span>

                                <span>
                                    <i class="fas fa-clock mr-2"></i>
                                    {{ $sharingSession->start_time ? \Carbon\Carbon::parse($sharingSession->start_time)->format('H:i') : '-' }}
                                    {{ $sharingSession->label_zona_waktu }}
                                </span>

                                <span>
                                    <i class="fas fa-map-marker-alt mr-2"></i>
                                    {{ $sharingSession->location ?? '-' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Info kanan --}}
                    <div class="glass-card rounded-[34px] p-6 md:p-8 shadow-xl">
                        <div class="mb-7">
                            <p class="text-sm font-bold uppercase tracking-widest text-blue-600">
                                Informasi Kegiatan
                            </p>

                            <h2 class="text-2xl font-extrabold text-slate-900 mt-2">
                                Ringkasan Sharing Session
                            </h2>
                        </div>

                        <div class="space-y-5">
                            <div class="flex gap-4">
                                <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                    <i class="fas fa-calendar-alt"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-slate-800">Tanggal</p>
                                    <p class="text-sm text-gray-500">{{ $sharingSession->session_date->format('d M Y') }}</p>
                                </div>
                            </div>

                            <div class="flex gap-4">
                                <div class="w-12 h-12 rounded-2xl bg-green-50 text-green-600 flex items-center justify-center shrink-0">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-slate-800">Waktu</p>
                                    <p class="text-sm text-gray-500">
                                        {{ $sharingSession->start_time ? \Carbon\Carbon::parse($sharingSession->start_time)->format('H:i') : '-' }}
                                        {{ $sharingSession->label_zona_waktu }} - Selesai
                                    </p>
                                </div>
                            </div>

                            <div class="flex gap-4">
                                <div class="w-12 h-12 rounded-2xl bg-orange-50 text-orange-500 flex items-center justify-center shrink-0">
                                    <i class="fas fa-map-marker-alt"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-slate-800">Lokasi</p>
                                    <p class="text-sm text-gray-500">{{ $sharingSession->location ?? '-' }}</p>
                                </div>
                            </div>

                            <div class="flex gap-4">
                                <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                                    <i class="fas fa-user-tie"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-slate-800">Narasumber</p>
                                    <p class="text-sm text-gray-500">
                                        {{ $sharingSession->speakerUser?->name ?? $sharingSession->speaker ?? '-' }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex gap-4">
                                <div class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                                    <i class="fas fa-user-check"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-slate-800">Moderator</p>
                                    <p class="text-sm text-gray-500">
                                        {{ $sharingSession->moderatorUser?->name ?? $sharingSession->moderator ?? '-' }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-8 p-5 rounded-3xl bg-gradient-to-br from-blue-600 to-indigo-600 text-white">
                            <p class="text-sm text-blue-100">
                                Periode minggu ini
                            </p>
                            <p class="font-bold mt-1">
                                {{ $weekStart->format('d M Y') }} - {{ $weekEnd->format('d M Y') }}
                            </p>
                        </div>

                        @php
                            $shareTitle = $sharingSession->title ?? 'Sharing Session Simagang';

                            $shareDate = $sharingSession->session_date
                                ? $sharingSession->session_date->format('d M Y')
                                : '-';

                            $shareTime = $sharingSession->start_time
                                ? \Carbon\Carbon::parse($sharingSession->start_time)->format('H:i') . ' ' . $sharingSession->label_zona_waktu
                                : '-';

                            $shareLocation = $sharingSession->location ?? '-';

                            $shareUrl = url()->current();

                            $shareText = "Yuk ikuti Sharing Session Simagang!\n\n"
                                . "Judul: " . $shareTitle . "\n"
                                . "Tanggal: " . $shareDate . "\n"
                                . "Waktu: " . $shareTime . "\n"
                                . "Lokasi: " . $shareLocation . "\n\n"
                                . "Detail kegiatan:\n" . $shareUrl;

                            $whatsappShareUrl = 'https://wa.me/?text=' . rawurlencode($shareText);
                        @endphp

                        <div class="share-box">
                            <div class="share-title">
                                <i class="fas fa-share-alt"></i>
                                Bagikan Kegiatan
                            </div>

                            <div class="share-actions">
                                <a href="{{ $whatsappShareUrl }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="share-btn share-whatsapp">
                                    <i class="fab fa-whatsapp"></i>
                                    WhatsApp
                                </a>

                                <button type="button"
                                        class="share-btn share-copy"
                                        onclick="copySharingSessionLink()">
                                    <i class="fas fa-link"></i>
                                    Salin Link
                                </button>
                            </div>

                            <div id="copyAlert" class="copy-alert">
                                <i class="fas fa-check-circle"></i>
                                Link berhasil disalin.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Deskripsi --}}
        <section class="pb-16">
            <div class="max-w-7xl mx-auto px-6">
                <div class="grid grid-cols-1 lg:grid-cols-[1.2fr_.8fr] gap-8">

                    <div class="glass-card rounded-[34px] p-7 md:p-9 shadow-lg">
                        <div class="flex items-center gap-4 mb-6">
                            <div class="w-14 h-14 rounded-2xl bg-cyan-50 text-cyan-600 flex items-center justify-center">
                                <i class="fas fa-align-left text-xl"></i>
                            </div>

                            <div>
                                <p class="text-sm font-bold uppercase tracking-widest text-blue-600">
                                    Deskripsi
                                </p>
                                <h2 class="text-2xl font-extrabold text-slate-900">
                                    Tentang Sharing Session Ini
                                </h2>
                            </div>
                        </div>

                        @if($sharingSession->description)
                            <div class="text-gray-600 leading-relaxed whitespace-pre-line text-base">
                                {{ $sharingSession->description }}
                            </div>
                        @else
                            <div class="rounded-3xl border border-dashed border-gray-200 bg-white/70 p-8 text-center text-gray-400">
                                <i class="fas fa-file-alt text-4xl text-gray-300 mb-4"></i>
                                <p class="font-semibold">
                                    Deskripsi sharing session belum tersedia.
                                </p>
                            </div>
                        @endif
                    </div>

                    {{-- Jadwal lain --}}
                    <div class="glass-card rounded-[34px] p-7 shadow-lg">
                        <div class="mb-6">
                            <p class="text-sm font-bold uppercase tracking-widest text-blue-600">
                                Jadwal Lain
                            </p>
                            <h2 class="text-2xl font-extrabold text-slate-900 mt-1">
                                Minggu Ini
                            </h2>
                        </div>

                        <div class="space-y-4">
                            @forelse($otherSharingSessions as $session)
                                <a href="{{ route('public.sharing-session.show', $session) }}"
                                   class="flex gap-4 bg-white rounded-3xl p-4 hover:shadow-md transition border border-blue-50 group">

                                    <div class="w-24 h-20 rounded-2xl overflow-hidden bg-blue-100 shrink-0">
                                        @if($session->documentation_photo_url)
                                            <img src="{{ $session->documentation_photo_url }}"
                                                 alt="{{ $session->title ?? 'Sharing Session' }}"
                                                 class="w-full h-full object-cover group-hover:scale-105 transition">
                                        @else
                                            <div class="w-full h-full bg-gradient-to-br from-blue-700 to-indigo-500 text-white flex items-center justify-center">
                                                <i class="fas fa-comments text-2xl"></i>
                                            </div>
                                        @endif
                                    </div>

                                    <div class="min-w-0">
                                        <h3 class="font-bold text-slate-900 leading-snug line-clamp-2">
                                            {{ $session->title ?? 'Materi Belum Diisi' }}
                                        </h3>

                                        <p class="text-xs text-gray-400 mt-2">
                                            <i class="fas fa-calendar-alt text-blue-500 mr-1"></i>
                                            {{ $session->session_date->format('d M Y') }}
                                            <span class="mx-1">•</span>
                                            <i class="fas fa-clock text-green-500 mr-1"></i>
                                            {{ $session->start_time ? \Carbon\Carbon::parse($session->start_time)->format('H:i') : '-' }}
                                            {{ $session->label_zona_waktu }}
                                        </p>
                                    </div>
                                </a>
                            @empty
                                <div class="rounded-3xl border border-dashed border-gray-200 bg-white/70 p-8 text-center text-gray-400">
                                    <i class="fas fa-calendar-plus text-3xl text-gray-300 mb-3"></i>
                                    <p class="font-semibold">
                                        Belum ada jadwal lain minggu ini.
                                    </p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                </div>
            </div>
        </section>
    </main>

    <!-- ===== FOOTER ===== -->
    <footer class="main-footer">
        <div class="footer-simple-inner">
            <div class="footer-logos-simple">
                <img src="{{ url('storage/vendor/logo_berakhlak.png') }}" alt="BerAkhlak">
                <img src="{{ url('storage/vendor/logo_banggamelayani.png') }}" alt="Bangga Melayani">
                <img src="{{ url('storage/vendor/logo_antikorupsi.png') }}" alt="Anti Korupsi">
            </div>

            <div class="copyright-simple">
                &copy; 2026 <strong>Simagang</strong> — BBLSDM Komdigi Makassar. All rights reserved.
            </div>

            <div class="social-links-simple">
                <a href="https://www.instagram.com/bblsdm.komdigi.makassar/" target="_blank" title="Instagram">
                    <i class="fab fa-instagram"></i>
                </a>

                <a href="https://www.komdigi.go.id/" target="_blank" title="Website">
                    <i class="fas fa-globe"></i>
                </a>

                <a href="https://www.tiktok.com/@balaikomdigimakassar" target="_blank" title="TikTok">
                    <i class="fab fa-tiktok"></i>
                </a>

                <a href="https://www.youtube.com/@bblsdm.komdigi.makassar" target="_blank" title="YouTube">
                    <i class="fab fa-youtube"></i>
                </a>
            </div>
        </div>
    </footer>

    <script>
        function copySharingSessionLink() {
            const url = window.location.href;

            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(url).then(function () {
                    showCopyAlert();
                }).catch(function () {
                    fallbackCopyText(url);
                });
            } else {
                fallbackCopyText(url);
            }
        }

        function fallbackCopyText(text) {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.style.position = 'fixed';
            textarea.style.left = '-9999px';
            textarea.style.top = '-9999px';

            document.body.appendChild(textarea);
            textarea.focus();
            textarea.select();

            try {
                document.execCommand('copy');
                showCopyAlert();
            } catch (err) {
                SimagangConfirm.info('Link belum bisa disalin otomatis. Silakan salin dari address bar browser.');
            }

            document.body.removeChild(textarea);
        }

        function showCopyAlert() {
            const alertBox = document.getElementById('copyAlert');

            if (!alertBox) return;

            alertBox.classList.add('show');

            setTimeout(function () {
                alertBox.classList.remove('show');
            }, 2200);
        }
    </script>

</body>
</html>