@extends('layouts.app')

@section('title', 'Detail Verifikasi Lowongan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/admin-lowongan-show.css') }}?v={{ @filemtime(public_path('css/pages/admin-lowongan-show.css')) }}">
@endpush

@section('content')
    <x-nama-kantor :id="$lowongan->tenant_id" tanda="halaman" />
    @php
        $logo = optional($lowongan->industri)->logo_industri
            ? asset('storage/' . $lowongan->industri->logo_industri)
            : 'https://ui-avatars.com/api/?name=' .
                urlencode(optional($lowongan->industri)->nama_industri ?? 'Industri') .
                '&background=4f46e5&color=fff';

        $status = $lowongan->status_verifikasi ?? 'pending';

        $badgeClass = match ($status) {
            'disetujui' => 'badge-green',
            'ditolak'   => 'badge-red',
            default     => 'badge-amber',
        };

        $badgeIcon = match ($status) {
            'disetujui' => 'fa-check-circle',
            'ditolak'   => 'fa-times-circle',
            default     => 'fa-clock',
        };

        $canEdit = auth()->user()->industri
            ? $lowongan->industri_id === auth()->user()->industri->id
            : $lowongan->industri_id === null;
    @endphp

    <div class="dash-bg py-8">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">

            <div class="page-actions">
                <a href="{{ route('admin.lowongan.index') }}" class="page-back"><i class="fas fa-arrow-left"></i> Kembali</a>
                <span class="badge {{ $badgeClass }}"><i class="fas {{ $badgeIcon }} text-xs"></i> {{ ucfirst($status) }}</span>
                @if ($status !== 'disetujui')
                    <form action="{{ route('admin.lowongan.approve', $lowongan->id) }}" method="POST" style="display:contents;"
                        data-confirm-title="Setujui lowongan ini?"
                        data-confirm-message="Lowongan akan ditandai Disetujui dan langsung tampil di halaman Lowongan untuk calon peserta magang."
                        data-confirm-subject="{{ $lowongan->judul_lowongan }}"
                        data-confirm-note="{{ $lowongan->industri->nama_industri ?? '' }}{{ $lowongan->posisi_magang ? ' · ' . $lowongan->posisi_magang : '' }}"
                        data-confirm-ok="Ya, setujui"
                        data-confirm-busy="Menyetujui…"
                        data-confirm-cancel="Batal"
                        data-confirm-tone="success"
                        data-confirm-icon="fa-circle-check">
                        @csrf @method('PATCH')
                        <button type="submit" class="page-btn page-btn--ok">
                            <i class="fas fa-check"></i> Setujui
                        </button>
                    </form>
                @endif
                @if ($canEdit)
                    <a href="{{ route('admin.lowongan.edit', $lowongan->id) }}" class="page-btn"><i class="fas fa-edit"></i> Edit</a>
                @endif
                @if ($status !== 'ditolak')
                    <button type="button" class="page-btn page-btn--danger"
                        onclick="window.dispatchEvent(new CustomEvent('open-reject-modal', { detail: { url: '{{ route('admin.lowongan.reject', $lowongan->id) }}', title: '{{ addslashes($lowongan->judul_lowongan) }}' } }))">
                        <i class="fas fa-times"></i> Tolak
                    </button>
                @endif
            </div>

            {{-- ── INFORMASI LOWONGAN ── --}}
            <div class="panel anim-2">
                <div class="section-header">
                    <div class="section-icon indigo"><i class="fas fa-briefcase"></i></div>
                    <div class="section-header-text">
                        <h3>Informasi Lowongan</h3>
                        <p>Detail informasi lowongan magang.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="detail-box">
                        <p class="detail-label">Industri</p>
                        <p class="detail-value">{{ optional($lowongan->industri)->nama_industri ?? '-' }}</p>
                    </div>
                    <div class="detail-box">
                        <p class="detail-label">Judul Lowongan</p>
                        <p class="detail-value">{{ $lowongan->judul_lowongan ?? '-' }}</p>
                    </div>
                    <div class="detail-box">
                        <p class="detail-label">Posisi Magang</p>
                        <p class="detail-value">{{ $lowongan->posisi_magang ?? '-' }}</p>
                    </div>
                    <div class="detail-box">
                        <p class="detail-label">Divisi</p>
                        <p class="detail-value">{{ $lowongan->divisi ?? '-' }}</p>
                    </div>
                    <div class="detail-box">
                        <p class="detail-label">Kuota Peserta</p>
                        <p class="detail-value">{{ $lowongan->kuota_peserta ?? 0 }} Peserta</p>
                    </div>
                    <div class="detail-box">
                        <p class="detail-label">Durasi Magang</p>
                        <p class="detail-value">{{ $lowongan->durasi_magang ?? '-' }}</p>
                    </div>
                    <div class="detail-box">
                        <p class="detail-label">Status Lowongan</p>
                        <p class="detail-value">{{ ucfirst($lowongan->status ?? '-') }}</p>
                    </div>
                    <div class="detail-box">
                        <p class="detail-label">Status Verifikasi</p>
                        <p class="detail-value">{{ ucfirst($lowongan->status_verifikasi ?? '-') }}</p>
                    </div>
                    <div class="detail-box">
                        <p class="detail-label">Tanggal Dibuat</p>
                        <p class="detail-value">
                            {{ optional($lowongan->created_at)->locale('id')->translatedFormat('d F Y, H:i') ?? '-' }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- ── FASILITAS ── --}}
            <div class="panel anim-3">
                <div class="section-header">
                    <div class="section-icon green"><i class="fas fa-gift"></i></div>
                    <div class="section-header-text">
                        <h3>Fasilitas</h3>
                        <p>Benefit yang akan didapatkan peserta magang.</p>
                    </div>
                </div>
                <div class="description-box">
                    <p class="text-slate-600 text-sm leading-relaxed whitespace-pre-line">
                        {{ $lowongan->fasilitas ?? '-' }}
                    </p>
                </div>
            </div>

            {{-- ── DESKRIPSI PEKERJAAN ── --}}
            <div class="panel anim-3">
                <div class="section-header">
                    <div class="section-icon blue"><i class="fas fa-file-alt"></i></div>
                    <div class="section-header-text">
                        <h3>Deskripsi Pekerjaan</h3>
                        <p>Penjelasan pekerjaan dan aktivitas magang.</p>
                    </div>
                </div>
                <div class="description-box">
                    <p class="text-slate-600 text-sm leading-relaxed whitespace-pre-line">
                        {{ $lowongan->deskripsi_pekerjaan ?? '-' }}
                    </p>
                </div>
            </div>

            {{-- ── REQUIREMENTS ── --}}
            <div class="panel anim-3">
                <div class="section-header">
                    <div class="section-icon amber"><i class="fas fa-list-check"></i></div>
                    <div class="section-header-text">
                        <h3>Requirements / Persyaratan</h3>
                        <p>Persyaratan peserta magang.</p>
                    </div>
                </div>
                <div class="description-box">
                    <p class="text-slate-600 text-sm leading-relaxed whitespace-pre-line">
                        {{ $lowongan->requirements ?? '-' }}
                    </p>
                </div>
            </div>

            {{-- ── INFORMASI INDUSTRI ── --}}
            <div class="panel anim-3">
                <div class="section-header">
                    <div class="section-icon green"><i class="fas fa-building"></i></div>
                    <div class="section-header-text">
                        <h3>Informasi Industri</h3>
                        <p>Informasi perusahaan pengaju lowongan.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div class="detail-box">
                        <p class="detail-label">Nama Industri</p>
                        <p class="detail-value">{{ optional($lowongan->industri)->nama_industri ?? '-' }}</p>
                    </div>
                    <div class="detail-box">
                        <p class="detail-label">Bidang Industri</p>
                        <p class="detail-value">{{ optional($lowongan->industri)->bidang_industri ?? '-' }}</p>
                    </div>
                    <div class="detail-box">
                        <p class="detail-label">Kota / Kabupaten</p>
                        <p class="detail-value">{{ optional($lowongan->industri)->kota_kabupaten ?? '-' }}</p>
                    </div>
                    <div class="detail-box">
                        <p class="detail-label">Email Industri</p>
                        <p class="detail-value break-all">{{ optional($lowongan->industri)->email_industri ?? '-' }}</p>
                    </div>
                    <div class="detail-box">
                        <p class="detail-label">Nomor Telepon</p>
                        <p class="detail-value">{{ optional($lowongan->industri)->nomor_telepon_industri ?? '-' }}</p>
                    </div>
                    <div class="detail-box">
                        <p class="detail-label">NIB</p>
                        <p class="detail-value">{{ optional($lowongan->industri)->nib ?? '-' }}</p>
                    </div>
                </div>
            </div>

            {{-- ── ALAMAT INDUSTRI ── --}}
            <div class="panel anim-3">
                <div class="section-header">
                    <div class="section-icon rose"><i class="fas fa-map-marker-alt"></i></div>
                    <div class="section-header-text">
                        <h3>Alamat Industri</h3>
                        <p>Lokasi lengkap perusahaan.</p>
                    </div>
                </div>
                <div class="description-box">
                    <p class="text-slate-600 text-sm leading-relaxed whitespace-pre-line">
                        {{ optional($lowongan->industri)->alamat_industri ?? '-' }}
                    </p>
                </div>
            </div>

            {{-- ── DESKRIPSI INDUSTRI ── --}}
            <div class="panel anim-3">
                <div class="section-header">
                    <div class="section-icon violet"><i class="fas fa-circle-info"></i></div>
                    <div class="section-header-text">
                        <h3>Deskripsi Industri</h3>
                        <p>Gambaran umum perusahaan.</p>
                    </div>
                </div>
                <div class="description-box">
                    <p class="text-slate-600 text-sm leading-relaxed whitespace-pre-line">
                        {{ optional($lowongan->industri)->deskripsi_industri ?? '-' }}
                    </p>
                </div>
            </div>

            {{-- ── FOOTER BACK ── --}}
            <div class="anim-4" style="padding-bottom:8px;">
                <a href="{{ route('admin.lowongan.index') }}" class="btn-back">
                    <i class="fas fa-arrow-left text-xs"></i>
                    Kembali ke Daftar Lowongan
                </a>
            </div>

        </div>
    </div>


    {{-- ── MODAL TOLAK ── --}}
    <div x-data="{ showRejectModal: false, rejectUrl: '', jobTitle: '' }"
         @open-reject-modal.window="showRejectModal = true; rejectUrl = $event.detail.url; jobTitle = $event.detail.title">
        <div x-show="showRejectModal" style="display:none;"
             class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-gray-900 bg-opacity-50 backdrop-blur-sm"
             x-transition.opacity>
            <div @click.away="showRejectModal = false"
                 class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 transform transition-all"
                 x-show="showRejectModal" x-transition.scale.origin.bottom>
                <div class="flex items-center justify-center w-12 h-12 mx-auto bg-orange-100 rounded-full mb-4">
                    <i class="fas fa-times-circle text-orange-500 text-xl"></i>
                </div>
                <h3 class="text-xl font-bold text-center text-gray-900 mb-2">Konfirmasi Tolak</h3>
                <p class="text-center text-gray-600 mb-6">
                    Apakah Anda yakin ingin menolak lowongan
                    <strong x-text="jobTitle"></strong>?
                    Lowongan ini tidak akan tampil untuk pelamar.
                </p>
                <div class="flex justify-center gap-3">
                    <button type="button" @click="showRejectModal = false"
                        class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-xl transition-colors">
                        Batal
                    </button>
                    <form :action="rejectUrl" method="POST" class="inline">
                        @csrf @method('PATCH')
                        <button type="submit"
                            class="px-5 py-2.5 text-sm font-medium text-white bg-orange-500 hover:bg-orange-600 rounded-xl transition-colors flex items-center gap-2">
                            <i class="fas fa-times"></i> Ya, Tolak
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

@endsection