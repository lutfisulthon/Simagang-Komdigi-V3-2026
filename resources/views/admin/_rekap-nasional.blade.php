{{-- Rekap lintas kantor di dashboard super admin saat "Semua kantor" dipilih. Butuh $rekapNasional (RekapNasionalService). --}}
@php
    $t = $rekapNasional['total'];
    $angka = fn ($n) => number_format($n, 0, ',', '.');
    $kartu = [
        ['Industri', $t['industri'], $t['industri_menunggu'] ? $angka($t['industri_menunggu']) . ' menunggu verifikasi' : 'mitra disetujui', 'fa-building', '#3b82f6', route('admin.mitra.index', ['jenis' => 'industri'])],
        ['Institusi', $t['institusi'], $angka($t['kampus']) . ' kampus, ' . $angka($t['sekolah']) . ' sekolah', 'fa-school', '#14b8a6', route('admin.mitra.index', ['jenis' => 'institusi'])],
        ['Mentor', $t['mentor'], 'aktif di semua kantor', 'fa-chalkboard-teacher', '#f97316', route('admin.mentor.index')],
        ['Peserta Aktif', $t['aktif'], $t['tanpa_mentor'] ? $angka($t['tanpa_mentor']) . ' belum punya mentor' : 'semua punya mentor', 'fa-users', '#22c55e', route('admin.intern.index')],
        ['Alumni', $t['alumni'], 'peserta selesai magang', 'fa-user-graduate', '#8b5cf6', route('admin.intern.index')],
        ['Lowongan', $t['lowongan'], 'dibuka, kuota ' . $angka($t['kuota']), 'fa-briefcase', '#f59e0b', route('admin.lowongan.index')],
        ['Sertifikat', $t['sertifikat'], 'sudah terbit', 'fa-certificate', '#ef4444', route('admin.report.index')],
        ['Kantor Magang', $t['kantor'], 'di ' . $angka($t['kota']) . ' kota/kabupaten', 'fa-map-marker-alt', '#64748b', route('admin.monitoring.industri.index')],
    ];
    $terbanyak = max(1, (int) $rekapNasional['kantor']->max('aktif'));
@endphp
<section aria-labelledby="rekap-nasional">
    <h2 id="rekap-nasional" class="section-label">Rekap Nasional</h2>
    <div class="nasional-grid">
        @foreach ($kartu as [$label, $jumlah, $ket, $ikon, $warna, $url])
            <a href="{{ $url }}" class="stat-tile" style="--stat-color:{{ $warna }};">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="nasional-ket">{{ $ket }}</p>
                        <p class="stat-label">{{ $label }}</p>
                        <p class="stat-value">{{ $angka($jumlah) }}</p>
                    </div>
                    <div class="stat-icon"><i class="fas {{ $ikon }}"></i></div>
                </div>
            </a>
        @endforeach
    </div>
</section>

<div class="panel">
    <h2 class="section-label">Peserta per Kantor</h2>
    <div class="overflow-x-auto">
        <table class="attendance-table min-w-full divide-y divide-gray-100">
            <thead>
                <tr>
                    <th style="text-align:left;">Kantor</th>
                    <th style="text-align:left;">Peserta Aktif</th>
                    <th>Alumni</th>
                    <th>Mentor</th>
                    <th>Lowongan Dibuka</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-50">
                @foreach ($rekapNasional['kantor']->take(10) as $k)
                    <tr>
                        <td style="text-align:left;">
                            <span class="font-semibold text-gray-800">{{ $k->nama }}</span>
                            <div class="text-xs text-gray-500">{{ $k->kota ?? 'Kota belum diisi' }}</div>
                            @if ($k->nonaktif)
                                <div class="text-xs" style="color:#b91c1c;">Dinonaktifkan</div>
                            @endif
                            @if ($k->tanpa_mentor)
                                <div class="text-xs" style="color:#b45309;">{{ $angka($k->tanpa_mentor) }} peserta belum punya mentor</div>
                            @endif
                        </td>
                        <td style="text-align:left;">
                            <div class="nasional-bar"><b>{{ $angka($k->aktif) }}</b><span><i style="width:{{ round($k->aktif / $terbanyak * 100) }}%"></i></span></div>
                        </td>
                        <td>{{ $angka($k->alumni) }}</td>
                        <td>{{ $angka($k->mentor) }}</td>
                        <td>{{ $angka($k->lowongan) }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.kantor-dilihat') }}" class="kantor-pilih">
                                @csrf
                                <input type="hidden" name="kantor" value="{{ $k->id }}">
                                <button type="submit" aria-label="Buka dashboard {{ $k->nama }}">Buka</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if ($rekapNasional['kantor']->count() > 10)
        <p class="text-xs text-gray-500 mt-4">Menampilkan 10 dari {{ $angka($rekapNasional['kantor']->count()) }} kantor dengan peserta aktif terbanyak. Kantor lain bisa dipilih di "Data kantor".</p>
    @endif
</div>
