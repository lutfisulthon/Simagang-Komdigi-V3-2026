@extends('layouts.app')

@section('title', 'Detail Mikro Skill - Sistem Magang')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/mentor-microskill-show.css') }}?v={{ @filemtime(public_path('css/pages/mentor-microskill-show.css')) }}">
@endpush

@section('content')
    <div class="dash-bg py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <div class="page-actions">
                <a href="{{ route('mentor.microskill.index') }}" class="page-back"><i class="fas fa-arrow-left"></i> Kembali</a>
                @if ($micro->link_micro)
                    <a href="{{ $micro->link_micro }}" target="_blank" rel="noopener" class="page-chip"><i class="fas fa-external-link-alt"></i> Buka Kursus</a>
                @endif
            </div>

            {{-- ── SUBMISSIONS TABLE ── --}}
            <div class="panel a2">
                <div class="panel-header flex items-center">
                    <i class="fas fa-users"></i>
                    <div class="min-w-0">
                        <h2>Data Peserta</h2>
                        <p class="text-xs text-slate-500 mt-0.5" style="word-break:break-word;">{{ $micro->judul_micro }}</p>
                    </div>
                    <div class="table-actions">
                        <span class="page-chip"><i class="fas fa-user-check"></i> {{ $submissions->total() }} peserta</span>
                    </div>
                </div>
                <div class="panel-body">
                    <p class="sec-label">Riwayat pengerjaan mikro skill</p>

                    <div class="desktop-table-wrap">
                        <table class="att-table">
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Institusi</th>
                                    <th>Dikirim</th>
                                    <th>Status</th>
                                    <th>Bukti Foto</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($submissions as $s)
                                    <tr class="att-tr">
                                        {{-- Nama --}}
                                        <td>
                                            <div style="display:flex;align-items:center;gap:10px;">
                                                <div class="avatar-sm">
                                                    {{ strtoupper(substr($s->intern->name, 0, 1)) }}
                                                </div>
                                                <span style="font-weight:600;color:#1e293b;">{{ $s->intern->name }}</span>
                                            </div>
                                        </td>

                                        {{-- Institusi --}}
                                        <td style="color:#64748b;">
                                            {{ $s->intern->institution ?? '—' }}
                                        </td>

                                        {{-- Tanggal dikirim --}}
                                        <td class="mono" style="font-size:12px;white-space:nowrap;">
                                            @if ($s->submitted_at)
                                                {{ \Carbon\Carbon::parse($s->submitted_at)->translatedFormat('d M Y, H:i') }}
                                            @else
                                                <span style="color:#d1d5db;">—</span>
                                            @endif
                                        </td>

                                        {{-- Status --}}
                                        <td>
                                            @if ($s->submitted_at)
                                                <span class="s-badge s-done">
                                                    <i class="fas fa-check-circle" style="font-size:10px;"></i> Selesai
                                                </span>
                                            @else
                                                <span class="s-badge s-none">
                                                    <i class="fas fa-minus-circle" style="font-size:10px;"></i> Belum
                                                </span>
                                            @endif
                                        </td>

                                        {{-- Bukti foto --}}
                                        <td>
                                            @if ($s->photo_path)
                                                @php $microSkillFilename = basename($s->photo_path); @endphp
                                                @php $microSkillUrl = URL::temporarySignedRoute('mentor.microskill.photo', now()->addMinutes(5), ['filename' => $microSkillFilename]); @endphp
                                                @can('view', $s)
                                                    <a href="{{ $microSkillUrl }}" target="_blank" class="btn-photo">
                                                        <i class="fas fa-image" style="font-size:10px;"></i> Lihat
                                                    </a>
                                                @else
                                                    <span style="color:#d1d5db;font-size:12px;">Tidak ada akses</span>
                                                @endcan
                                            @else
                                                <span style="color:#d1d5db;font-size:12px;">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" style="padding:48px;text-align:center;color:#94a3b8;">
                                            <i class="fas fa-inbox"
                                                style="font-size:36px;display:block;margin-bottom:10px;opacity:.4;"></i>
                                            <p style="font-size:14px;font-weight:600;color:#64748b;margin-bottom:4px;">Belum
                                                ada peserta</p>
                                            <p style="font-size:12px;">Belum ada peserta yang mengerjakan mikro skill ini
                                            </p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mobile-cards">
                        @forelse($submissions as $s)
                            <div class="mobile-card {{ !$loop->first ? 'mt-3' : '' }}">
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <div class="avatar-sm">
                                        {{ strtoupper(substr($s->intern->name, 0, 1)) }}
                                    </div>
                                    <div style="min-width:0;flex:1;">
                                        <p
                                            style="margin:0;font-size:13px;font-weight:700;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                            {{ $s->intern->name }}
                                        </p>
                                        <p
                                            style="margin:0;font-size:12px;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                            {{ $s->intern->institution ?? '—' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="mobile-grid">
                                    <div>
                                        <span class="mobile-item-label">Dikirim</span>
                                        <div class="mono" style="font-size:12px;color:#374151;">
                                            @if ($s->submitted_at)
                                                {{ \Carbon\Carbon::parse($s->submitted_at)->translatedFormat('d M Y, H:i') }}
                                            @else
                                                <span style="color:#d1d5db;">—</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div>
                                        <span class="mobile-item-label">Status</span>
                                        @if ($s->submitted_at)
                                            <span class="s-badge s-done">
                                                <i class="fas fa-check-circle" style="font-size:10px;"></i> Selesai
                                            </span>
                                        @else
                                            <span class="s-badge s-none">
                                                <i class="fas fa-minus-circle" style="font-size:10px;"></i> Belum
                                            </span>
                                        @endif
                                    </div>

                                    <div>
                                        <span class="mobile-item-label">Bukti Foto</span>
                                        @if ($s->photo_path)
                                            @php
                                                $photoUrl = URL::temporarySignedRoute(
                                                    'mentor.microskill.photo',
                                                    now()->addMinutes(5),
                                                    ['filename' => basename($s->photo_path)],
                                                );
                                            @endphp
                                            @can('view', $s)
                                                <a href="{{ $photoUrl }}" target="_blank" class="btn-photo">
                                                    <i class="fas fa-image" style="font-size:10px;"></i> Lihat
                                                </a>
                                            @else
                                                <span style="color:#d1d5db;font-size:12px;">Tidak ada akses</span>
                                            @endcan
                                        @else
                                            <span style="color:#d1d5db;font-size:12px;">—</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div style="padding:20px 10px;text-align:center;color:#94a3b8;">
                                <i class="fas fa-inbox"
                                    style="font-size:32px;display:block;margin-bottom:10px;opacity:.4;"></i>
                                <p style="font-size:14px;font-weight:600;color:#64748b;margin-bottom:4px;">Belum ada peserta
                                </p>
                                <p style="font-size:12px;">Belum ada peserta yang mengerjakan mikro skill ini</p>
                            </div>
                        @endforelse
                    </div>

                    {{-- ── Pagination ── --}}
                    @if ($submissions->hasPages())
                        <div class="pagination-row">
                            <p style="font-size:12px;color:#94a3b8;">
                                Menampilkan {{ $submissions->firstItem() }}–{{ $submissions->lastItem() }} dari
                                {{ $submissions->total() }} peserta
                            </p>
                            <div style="display:flex;gap:6px;flex-wrap:wrap;">

                                {{-- Prev --}}
                                @if ($submissions->onFirstPage())
                                    <span
                                        style="display:inline-flex;align-items:center;gap:4px;padding:6px 12px;background:#f1f5f9;border:1px solid #e8eeff;border-radius:8px;font-size:12px;font-weight:600;color:#cbd5e1;cursor:not-allowed;">
                                        <i class="fas fa-chevron-left"></i> Prev
                                    </span>
                                @else
                                    <a href="{{ $submissions->previousPageUrl() }}"
                                        style="display:inline-flex;align-items:center;gap:4px;padding:6px 12px;background:#f1f5f9;border:1px solid #e8eeff;border-radius:8px;font-size:12px;font-weight:600;color:#1e40af;text-decoration:none;transition:all .2s;"
                                        onmouseover="this.style.background='#dbeafe';this.style.borderColor='#bfdbfe';"
                                        onmouseout="this.style.background='#f1f5f9';this.style.borderColor='#e8eeff';">
                                        <i class="fas fa-chevron-left"></i> Prev
                                    </a>
                                @endif

                                {{-- Page numbers --}}
                                @foreach ($submissions->getUrlRange(max(1, $submissions->currentPage() - 2), min($submissions->lastPage(), $submissions->currentPage() + 2)) as $page => $url)
                                    @if ($page === $submissions->currentPage())
                                        <button
                                            style="display:inline-flex;align-items:center;padding:6px 12px;background:#3b4fd8;border:1px solid #3b4fd8;border-radius:8px;font-size:12px;font-weight:700;color:#fff;cursor:pointer;">
                                            {{ $page }}
                                        </button>
                                    @else
                                        <a href="{{ $url }}"
                                            style="display:inline-flex;align-items:center;padding:6px 12px;background:#f1f5f9;border:1px solid #e8eeff;border-radius:8px;font-size:12px;font-weight:600;color:#1e40af;text-decoration:none;transition:all .2s;"
                                            onmouseover="this.style.background='#dbeafe';this.style.borderColor='#bfdbfe';"
                                            onmouseout="this.style.background='#f1f5f9';this.style.borderColor='#e8eeff';">
                                            {{ $page }}
                                        </a>
                                    @endif
                                @endforeach

                                {{-- Next --}}
                                @if ($submissions->hasMorePages())
                                    <a href="{{ $submissions->nextPageUrl() }}"
                                        style="display:inline-flex;align-items:center;gap:4px;padding:6px 12px;background:#f1f5f9;border:1px solid #e8eeff;border-radius:8px;font-size:12px;font-weight:600;color:#1e40af;text-decoration:none;transition:all .2s;"
                                        onmouseover="this.style.background='#dbeafe';this.style.borderColor='#bfdbfe';"
                                        onmouseout="this.style.background='#f1f5f9';this.style.borderColor='#e8eeff';">
                                        Next <i class="fas fa-chevron-right"></i>
                                    </a>
                                @else
                                    <span
                                        style="display:inline-flex;align-items:center;gap:4px;padding:6px 12px;background:#f1f5f9;border:1px solid #e8eeff;border-radius:8px;font-size:12px;font-weight:600;color:#cbd5e1;cursor:not-allowed;">
                                        Next <i class="fas fa-chevron-right"></i>
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
@endsection
