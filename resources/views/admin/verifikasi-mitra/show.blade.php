@extends('layouts.app')

@section('title', 'Tinjau Mitra')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pages/mentor-dashboard.css') }}?v={{ @filemtime(public_path('css/pages/mentor-dashboard.css')) }}">
<link rel="stylesheet" href="{{ asset('css/pages/mitra-approval.css') }}?v={{ @filemtime(public_path('css/pages/mitra-approval.css')) }}">
@endpush

@section('content')
@php
    /** Kontrak: docs/approval-mitra/kontrak-frontend.md §3 */
    $r = $row;
    $s = $r['status'];
    [$bl, $bt, $bi] = [
        'menunggu' => ['Menunggu verifikasi', 'tone-amber', 'fa-hourglass-half'],
        'disetujui' => ['Disetujui', 'tone-green', 'fa-circle-check'],
        'ditolak' => ['Ditolak', 'tone-rose', 'fa-circle-xmark'],
        'draf' => ['Belum diajukan', 'tone-slate', 'fa-pen-to-square'],
    ][$s] ?? [ucfirst($s), 'tone-slate', 'fa-circle'];
    $isIndustri = $r['jenis'] === 'industri';
    $fmt = fn ($iso) => $iso ? \Illuminate\Support\Carbon::parse($iso)->locale('id')->translatedFormat('j F Y, H:i') : '-';
    $ago = fn ($iso) => $iso ? \Illuminate\Support\Carbon::parse($iso)->locale('id')->diffForHumans() : '-';
    $eventLabel = [
        'dibuat' => 'Akun dibuat', 'diajukan' => 'Mengajukan verifikasi', 'diajukan_ulang' => 'Mengajukan ulang verifikasi',
        'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'menunggu' => 'Menunggu verifikasi', 'draf' => 'Kembali ke draf',
    ];
    $eventTone = ['disetujui' => '#16a34a', 'ditolak' => '#e11d48', 'diajukan' => '#d97706', 'diajukan_ulang' => '#d97706', 'menunggu' => '#d97706'];
    $longFields = ['Deskripsi'];
@endphp

<div class="mdash apv py-7">
    <div class="mdash-in max-w-7xl mx-auto px-4 sm:px-6 lg:px-8"
         x-data="{ tolak: {{ $errors->has('alasan') ? 'true' : 'false' }}, setuju: false, alasan: @js(old('alasan', '')), sending: false, cek: [], total: {{ count($checklist) }} }">
        {{-- Baris aksi di luar bagian native: tombolnya ikut filter mode gelap global --}}
        <div class="mdash-sec">
            <div class="page-actions a1" style="margin:0;">
                <a href="{{ route('admin.verifikasi-mitra.index') }}" class="page-back"><i class="fas fa-arrow-left"></i> Verifikasi Mitra</a>
            </div>
        </div>

        <div class="mdash-sec apv" data-dm-native style="display:flex;flex-direction:column;gap:20px;">

            <div class="apv-grid">

                {{-- KIRI: identitas + data profil --}}
                <div class="m-stack a2">
                    <div class="m-card">
                        <div class="apv-head">
                            <span class="apv-logo apv-logo--lg {{ $isIndustri ? 'tone-violet' : 'tone-blue' }}">
                                @if (! empty($r['logo']))<img src="{{ $r['logo'] }}" alt="Logo {{ $r['nama'] }}">@else<i class="fas {{ $isIndustri ? 'fa-building' : 'fa-school' }}"></i>@endif
                            </span>
                            <div style="min-width:0;">
                                <h2>{{ $r['nama'] }}</h2>
                                <p>{{ $isIndustri ? 'Mitra industri' : 'Mitra pendidikan' }}{{ ! empty($r['kota']) ? ' · ' . $r['kota'] : '' }}
                                    · {{ $s === 'draf' ? 'akun dibuat ' . $ago($r['history'][0]['at'] ?? null) : 'diajukan ' . $ago($r['submitted_at'] ?? null) }}</p>
                            </div>
                            <span class="s-badge {{ $bt }}"><i class="fas {{ $bi }}"></i> {{ $bl }}</span>
                        </div>
                        <dl class="apv-dl apv-dl--3">
                            <div><dt>Penanggung jawab</dt><dd>{{ $r['pic'][0] }}</dd></div>
                            <div><dt>Email akun</dt><dd>{{ $r['pic'][1] }}</dd></div>
                            <div><dt>Kelengkapan profil</dt><dd>{{ $r['completion']['percent'] }}%</dd>
                                @if ($r['completion']['missing'])<p class="m-meta" style="margin-top:2px;">Belum diisi: {{ implode(', ', $r['completion']['missing']) }}</p>@endif
                            </div>
                        </dl>
                    </div>

                    <div class="m-card">
                        <div class="m-card__head" style="padding-bottom:16px;">
                            <div class="m-ico tone-violet"><i class="fas {{ $isIndustri ? 'fa-building' : 'fa-school' }}"></i></div>
                            <div>
                                <h2 class="m-title">Data {{ $isIndustri ? 'perusahaan' : 'institusi' }}</h2>
                                <p class="m-sub">Periksa kecocokan data sebelum memutuskan</p>
                            </div>
                        </div>
                        <dl class="apv-dl">
                            @foreach ($r['profil'] as $label => $value)
                                <div class="{{ in_array($label, $longFields, true) ? 'is-wide' : '' }}">
                                    <dt>{{ $label }}</dt>
                                    @if (blank($value) || $value === '-')
                                        <dd class="is-empty">Belum diisi</dd>
                                    @elseif ($label === 'Logo')
                                        <dd><img src="{{ asset('storage/' . $value) }}" alt="Logo" style="height:40px;border-radius:8px;"></dd>
                                    @else
                                        <dd class="{{ in_array($label, $longFields, true) ? 'is-text' : '' }}">{{ $value }}</dd>
                                    @endif
                                </div>
                            @endforeach
                        </dl>
                    </div>
                </div>

                {{-- KANAN: keputusan + panduan + riwayat --}}
                <div class="m-stack a3">
                    <div class="m-card">
                        <div class="m-card__head">
                            <div class="m-ico {{ $bt }}"><i class="fas fa-clipboard-check"></i></div>
                            <div>
                                <h2 class="m-title">Keputusan</h2>
                                <p class="m-sub">{{ $s === 'menunggu' ? 'Mitra dikabari lewat lonceng dan email' : 'Pengajuan ini sudah diputuskan' }}</p>
                            </div>
                        </div>
                        <div class="m-card__body">
                            @if ($s === 'menunggu')
                                @if ($late)
                                    <p class="apv-late"><i class="fas fa-triangle-exclamation"></i> Sudah menunggu lebih dari {{ \App\Services\MitraVerifikasiService::BATAS_HARI }} hari, mohon diprioritaskan.</p>
                                @endif
                                <p class="apv-sec-lbl" style="margin-top:0;">Periksa sebelum menyetujui</p>
                                <ul class="apv-checklist">
                                    @foreach ($checklist as $k => $label)
                                        <li>
                                            <label :class="cek.includes('{{ $k }}') ? 'is-on' : ''">
                                                <input type="checkbox" value="{{ $k }}" x-model="cek">
                                                <span>{{ $label }}</span>
                                            </label>
                                        </li>
                                    @endforeach
                                </ul>
                                <p class="apv-progress" :class="cek.length === total ? 'is-full' : ''" aria-live="polite">
                                    <span x-text="cek.length"></span> dari {{ count($checklist) }} poin diperiksa
                                </p>
                                <div class="apv-actions">
                                    <button type="button" class="apv-btn apv-btn--ok" style="flex:1;" :disabled="cek.length < total"
                                            :title="cek.length < total ? 'Centang semua poin pemeriksaan dulu' : ''" x-on:click="setuju = true"><i class="fas fa-check"></i> Setujui</button>
                                    <button type="button" class="apv-btn apv-btn--bad" style="flex:1;" x-on:click="tolak = true; $nextTick(() => $refs.alasan.focus())"><i class="fas fa-xmark"></i> Tolak</button>
                                </div>
                                <p class="m-meta" style="margin-top:10px;">Menolak tidak perlu daftar centang, cukup tulis alasannya.</p>
                            @elseif ($s === 'draf')
                                <div class="apv-decided">
                                    <span class="apv-state__ico tone-slate"><i class="fas fa-pen-to-square"></i></span>
                                    <div>
                                        <p class="m-name">Belum mengajukan verifikasi</p>
                                        <p class="m-meta">Kelengkapan profil {{ $r['completion']['percent'] }}%. Tombol setujui dan tolak muncul setelah mitra mengajukan.</p>
                                    </div>
                                </div>
                            @else
                                <div class="apv-decided">
                                    <span class="apv-state__ico {{ $bt }}"><i class="fas {{ $bi }}"></i></span>
                                    <div>
                                        <p class="m-name">{{ $bl }} oleh {{ $r['reviewer'] ?? 'Admin' }}</p>
                                        <p class="m-meta">{{ $fmt($r['reviewed_at'] ?? null) }}</p>
                                    </div>
                                </div>
                                @if ($s === 'ditolak' && ! empty($r['reason']))
                                    <div class="apv-reason">
                                        <p class="apv-reason__lbl">Alasan penolakan</p>
                                        <p>{{ $r['reason'] }}</p>
                                        <small>Mitra bisa memperbaiki data lalu mengajukan ulang.</small>
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>

                    <div class="m-card">
                        <div class="m-card__head">
                            <div class="m-ico tone-violet"><i class="fas fa-clock-rotate-left"></i></div>
                            <div>
                                <h2 class="m-title">Riwayat</h2>
                                <p class="m-sub">Pengajuan dan keputusan sebelumnya</p>
                            </div>
                        </div>
                        <div class="m-card__body">
                            <ol class="apv-tl">
                                @foreach (array_reverse($r['history'] ?? []) as $h)
                                    <li style="--ti: {{ $eventTone[$h['event']] ?? '#2563eb' }};">
                                        <b>{{ $eventLabel[$h['event']] ?? ucfirst($h['event']) }}</b>
                                        <span>{{ $h['by'] ?? '-' }} · {{ $fmt($h['at'] ?? null) }}</span>
                                        @if (! empty($h['note']))<p>{{ $h['note'] }}</p>@endif
                                        @if (! empty($h['checks']))
                                            <ul class="apv-checks" aria-label="Poin yang diperiksa">
                                                @foreach ($h['checks'] as $c)<li>{{ $c }}</li>@endforeach
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            @if ($s === 'menunggu')
                {{-- Konfirmasi setujui --}}
                <div class="apv-modal" x-cloak x-show="setuju" x-transition.opacity x-on:keydown.escape.window="setuju = false" x-on:click.self="setuju = false"
                     role="dialog" aria-modal="true" aria-labelledby="apv-setuju-title">
                    <form method="POST" action="{{ route('admin.verifikasi-mitra.approve', $r['key']) }}" class="apv-modal__box" x-on:submit="sending = true">
                        @csrf
                        <template x-for="k in cek" :key="k"><input type="hidden" name="cek[]" :value="k"></template>
                        <h3 id="apv-setuju-title">Setujui {{ $r['nama'] }}?</h3>
                        <p>Akun langsung aktif: semua menu terbuka dan mitra dikabari lewat lonceng dan email.</p>
                        <div class="apv-actions">
                            <button type="button" class="apv-btn apv-btn--soft" x-on:click="setuju = false">Batal</button>
                            <button type="submit" class="apv-btn apv-btn--ok" :disabled="sending"><i class="fas" :class="sending ? 'fa-spinner fa-spin' : 'fa-check'"></i> Ya, setujui</button>
                        </div>
                    </form>
                </div>

                {{-- Tolak dengan alasan --}}
                <div class="apv-modal" x-cloak x-show="tolak" x-transition.opacity x-on:keydown.escape.window="tolak = false" x-on:click.self="tolak = false"
                     role="dialog" aria-modal="true" aria-labelledby="apv-tolak-title">
                    <form method="POST" action="{{ route('admin.verifikasi-mitra.reject', $r['key']) }}" class="apv-modal__box" x-on:submit="sending = true">
                        @csrf
                        <h3 id="apv-tolak-title">Tolak {{ $r['nama'] }}</h3>
                        <p>Alasan dikirim ke mitra lewat lonceng dan email, supaya mereka tahu apa yang harus diperbaiki sebelum mengajukan ulang.</p>
                        <div class="apv-chips" aria-label="Alasan cepat">
                            @foreach ($reasons as $reason)
                                <button type="button" x-on:click="alasan = @js($reason); $refs.alasan.focus()">{{ $reason }}</button>
                            @endforeach
                        </div>
                        <label for="apv-alasan" class="apv-sec-lbl" style="display:block;margin:0 0 6px;">Alasan penolakan</label>
                        <textarea id="apv-alasan" name="alasan" x-ref="alasan" x-model="alasan" maxlength="500" class="apv-textarea"
                                  placeholder="Contoh: NIB tidak ditemukan di OSS. Mohon unggah NIB yang benar."></textarea>
                        <p class="apv-count"><span x-text="alasan.length"></span>/500</p>
                        @error('alasan') <p class="apv-err">{{ $message }}</p> @enderror
                        <div class="apv-actions">
                            <button type="button" class="apv-btn apv-btn--soft" x-on:click="tolak = false">Batal</button>
                            <button type="submit" class="apv-btn" style="background:#e11d48 !important;" :disabled="alasan.trim().length < 10 || sending">
                                <i class="fas" :class="sending ? 'fa-spinner fa-spin' : 'fa-xmark'"></i> Tolak pengajuan
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
