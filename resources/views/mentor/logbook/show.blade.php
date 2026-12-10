@extends('layouts.app')

@section('title', 'Detail Logbook - Sistem Magang')

@push('styles')
    <style>

        *,
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .mentor-logbook-page {
            min-height: 100vh;
            background: #f1f5ff;
        }


        .panel-shell {
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 1px 3px rgba(20, 40, 120, 0.06), 0 4px 18px rgba(20, 40, 120, 0.06);
            overflow: hidden;
        }

        .section-card {
            background: #f8faff;
            border: 1px solid #e8eeff;
            border-radius: 18px;
        }

        .soft-badge {
            background: linear-gradient(135deg, #eff6ff, #f5f3ff);
            border: 1px solid #dbeafe;
        }

        .status-pill {
            display: inline-flex;
            gap: 8px;
            padding: 10px 14px;
            border-radius: 999px;
            font-weight: 700;
        }

        .status-pill.pending {
            background: #fff7ed;
            color: #c2410c;
            border: 1px solid #fed7aa;
        }

        .status-pill.approved {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }

        .approval-textarea {
            width: 100%;
            min-height: 100px;
            padding: 12px;
            border-radius: 12px;
            border: 1.5px solid #dbeafe;
        }

    </style>
@endpush

@section('content')
    <div class="mentor-logbook-page py-6 sm:py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="page-actions">
                <a href="{{ url()->previous() }}" class="page-back"><i class="fas fa-arrow-left"></i> Kembali</a>
                <a href="{{ route('mentor.logbook.index') }}" class="page-chip"><i class="fas fa-list"></i> Semua Logbook</a>
                @if (!$logbook->approval_status || $logbook->approval_status === 'pending')
                    <a href="#approval-section" class="page-btn page-btn--warn"><i class="fas fa-check-double"></i> Setujui</a>
                @endif
            </div>

            <div class="panel overflow-hidden">
                <div class="panel-header flex items-center">
                    <i class="fas fa-clipboard-list"></i>
                    <h2>Detail Logbook</h2>
                    <div class="table-actions">
                        <span class="page-chip"><i class="fas fa-calendar-day"></i> {{ \Carbon\Carbon::parse($logbook->date)->format('d M Y') }}</span>
                    </div>
                </div>

                <div class="grid gap-6 p-5 sm:p-8 lg:grid-cols-2">
                    <div class="section-card p-5 sm:p-6 lg:col-span-2">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-100 text-blue-600">
                                <i class="fas fa-user-check"></i>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-[0.25em] text-blue-500">Identitas</p>
                                <h3 class="text-lg font-bold text-slate-900">Anak magang</h3>
                            </div>
                        </div>
                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            <div class="rounded-2xl bg-white px-4 py-4 shadow-sm border border-slate-100">
                                <p class="text-xs uppercase tracking-wide text-slate-400">Nama</p>
                                <p class="mt-1 text-sm sm:text-base font-semibold text-slate-900">
                                    {{ $logbook->intern->name }}</p>
                            </div>
                            <div class="rounded-2xl bg-white px-4 py-4 shadow-sm border border-slate-100">
                                <p class="text-xs uppercase tracking-wide text-slate-400">Instansi</p>
                                <p class="mt-1 text-sm sm:text-base font-semibold text-slate-900">
                                    {{ $logbook->intern->institution }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="section-card p-5 sm:p-6">
                        <div class="flex items-center gap-3 mb-4">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-100 text-blue-600">
                                <i class="fas fa-tasks"></i>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-[0.25em] text-blue-500">Aktivitas</p>
                                <h3 class="text-lg font-bold text-slate-900">Isi logbook</h3>
                            </div>
                        </div>
                        <div class="rounded-2xl bg-white border border-slate-100 p-4 sm:p-5 shadow-sm">
                            <p class="whitespace-pre-line text-sm sm:text-[15px] leading-7 text-slate-700">
                                {{ $logbook->activity }}</p>
                        </div>
                    </div>

                    <div class="section-card p-5 sm:p-6">
                        <div class="flex items-center gap-3 mb-4">
                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-100 text-indigo-600">
                                <i class="fas fa-camera"></i>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-[0.25em] text-indigo-500">Dokumentasi</p>
                                <h3 class="text-lg font-bold text-slate-900">Foto kegiatan</h3>
                            </div>
                        </div>
                        @if ($logbook->photo_path)
                            @php
                                $photoUrl = URL::temporarySignedRoute('mentor.logbook.photo', now()->addMinutes(5), [
                                    'filename' => basename($logbook->photo_path),
                                ]);
                            @endphp
                            @can('view', $logbook)
                                <div
                                    class="relative group overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 shadow-sm">
                                    <img src="{{ $photoUrl }}"
                                        class="h-72 w-full object-cover transition duration-300 group-hover:scale-[1.02]"
                                        alt="Foto Logbook" onclick="window.open('{{ $photoUrl }}', '_blank')" loading="lazy" decoding="async" />
                                    <button type="button"
                                        class="absolute bottom-4 right-4 inline-flex items-center gap-2 rounded-full bg-white/95 px-4 py-2 text-sm font-semibold text-blue-700 shadow-lg transition hover:bg-white"
                                        onclick="window.open('{{ $photoUrl }}', '_blank')">
                                        <i class="fas fa-up-right-from-square"></i>
                                        Lihat penuh
                                    </button>
                                </div>
                                <p class="mt-3 text-xs text-slate-500"><i class="fas fa-circle-info mr-1 text-blue-500"></i>
                                    Klik gambar atau tombol untuk membuka ukuran penuh.</p>
                            @else
                                <div
                                    class="flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center">
                                    <p class="mt-3 text-sm font-medium text-slate-500">Tidak ada akses.</p>
                                </div>
                            @endcan
                        @else
                            <div
                                class="flex flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center">
                                <i class="fas fa-image text-4xl text-slate-300"></i>
                                <p class="mt-3 text-sm font-medium text-slate-500">Tidak ada foto dokumentasi.</p>
                            </div>
                        @endif
                    </div>

                    <div class="section-card p-5 sm:p-6 lg:col-span-2" id="approval-section">
                        @php
                            $status = $logbook->approval_status ?? 'pending';
                            $statusLabel = $status === 'approved' ? 'Disetujui' : 'Menunggu review';
                        @endphp

                        <div class="flex items-center gap-3 mb-4">
                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
                                <i class="fas fa-clipboard-check"></i>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-[0.25em] text-emerald-500">Tinjauan</p>
                                <h3 class="text-lg font-bold text-slate-900">Approval dan catatan</h3>
                            </div>
                        </div>

                        <div class="mt-3 grid gap-4 lg:grid-cols-3">
                            <div class="rounded-2xl bg-white px-4 py-4 shadow-sm border border-slate-100">
                                <p class="text-xs uppercase tracking-wide text-slate-400">Status</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900"><span
                                        class="status-pill {{ $status }}">{{ $statusLabel }}</span></p>
                            </div>
                            <div class="rounded-2xl bg-white px-4 py-4 shadow-sm border border-slate-100">
                                <p class="text-xs uppercase tracking-wide text-slate-400">Disetujui oleh</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900">{{ $logbook->approver?->name ?? '-' }}
                                </p>
                            </div>
                            <div class="rounded-2xl bg-white px-4 py-4 shadow-sm border border-slate-100">
                                <p class="text-xs uppercase tracking-wide text-slate-400">Waktu approval</p>
                                <p class="mt-1 text-sm font-semibold text-slate-900">
                                    {{ $logbook->approved_at ? \Carbon\Carbon::parse($logbook->approved_at)->format('d M Y H:i') : '-' }}
                                </p>
                            </div>
                        </div>

                        @if ($status === 'approved')
                            <div class="rounded-2xl bg-white p-4 shadow-sm border border-slate-100 mt-4">
                                <p class="text-xs uppercase tracking-wide text-slate-400">Catatan approval</p>
                                <p class="mt-2 text-sm font-semibold text-slate-900 whitespace-pre-line">
                                    {{ $logbook->approval_note ?: '-' }}</p>

                                <p class="mt-3 text-xs text-slate-500">Disetujui oleh
                                    <strong>{{ $logbook->approver?->name ?? '-' }}</strong>
                                    pada
                                    {{ $logbook->approved_at ? \Carbon\Carbon::parse($logbook->approved_at)->format('d M Y H:i') : '-' }}
                                </p>
                            </div>
                        @else
                            <div class="mt-4">
                                <form action="{{ route('mentor.logbook.approve', $logbook) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <label class="mb-2 block text-sm font-semibold text-slate-700">Catatan approval
                                        (opsional)</label>
                                    <textarea name="note" rows="4" class="approval-textarea"
                                        placeholder="Tulis alasan atau arahan lanjutan jika perlu.">{{ old('note', $logbook->approval_note) }}</textarea>
                                    @error('note')
                                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                                    @enderror

                                    <div class="mt-4">
                                        <button type="submit" name="status" value="approved" class="page-btn page-btn--ok">
                                            <i class="fas fa-circle-check"></i> Approve</button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>

                </div>
            </div>
        </div>
    </div>
@endsection
