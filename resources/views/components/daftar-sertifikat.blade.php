{{-- Daftar status sertifikat peserta (data dari DaftarSertifikatService). bisaMenilai=false: hanya melihat. --}}
@props(['judul', 'rute', 'interns', 'jumlah', 'hariIni', 'bisaCetak', 'bisaMenilai' => false])
<div class="dash-bg py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-stat-card color="red" icon="fa-star" :value="$jumlah['belum']" label="Belum Dinilai" :href="route($rute . '.index', ['status' => 'belum'])" class="kcard--link" />
            <x-stat-card color="amber" icon="fa-clock" :value="$jumlah['menunggu']" label="Menunggu Tanggal Terbit" :href="route($rute . '.index', ['status' => 'menunggu'])" class="kcard--link" />
            <x-stat-card color="green" icon="fa-circle-check" :value="$jumlah['terbit']" label="Sudah Terbit" :href="route($rute . '.index', ['status' => 'terbit'])" class="kcard--link" />
        </div>

        @unless ($bisaCetak)
            <div class="panel p-4 sm:p-6">
                <p class="text-sm text-gray-600">
                    <i class="fas fa-info-circle text-amber-600 mr-2"></i>
                    <strong>{{ $bisaMenilai ? 'Nilai sudah bisa diisi, tetapi sertifikat' : 'Sertifikat' }} belum bisa dicetak.</strong>
                    @if ($bisaMenilai)
                        Pengelola kantor Anda perlu melengkapi tanda tangan dan datanya di menu Template Sertifikat (akun industri).
                    @else
                        Lengkapi dulu tanda tangan dan datanya di <a href="{{ route('industri.sertifikat.edit') }}" class="font-bold text-blue-600">Template Sertifikat</a>.
                    @endif
                </p>
            </div>
        @endunless

        <div class="panel panel-filter">
            <div class="panel-header">
                <i class="fas fa-sliders-h text-blue-200"></i>
                <h2>Filter Data</h2>
            </div>
            <div class="panel-body">
                <form method="GET" action="{{ route($rute . '.index') }}">
                    <div class="filter-grid">
                        <div class="filter-group">
                            <label class="filter-label" for="search"><i class="fas fa-user"></i> Nama Peserta</label>
                            <input type="text" id="search" name="search" class="filter-input" value="{{ request('search') }}" placeholder="Ketik nama peserta...">
                        </div>
                        <div class="filter-group">
                            <label class="filter-label" for="status"><i class="fas fa-info-circle"></i> Status</label>
                            <select id="status" name="status" class="filter-select">
                                <option value="">Semua</option>
                                <option value="belum" @selected(request('status') === 'belum')>Belum dinilai</option>
                                <option value="menunggu" @selected(request('status') === 'menunggu')>Menunggu tanggal terbit</option>
                                <option value="terbit" @selected(request('status') === 'terbit')>Sudah terbit</option>
                            </select>
                        </div>
                        <div class="filter-actions">
                            <button type="submit" class="btn-filter"><i class="fas fa-search"></i> Filter</button>
                            @if (request()->anyFilled(['search', 'status']))
                                <a href="{{ route($rute . '.index') }}" class="btn-clear" title="Hapus filter"><i class="fas fa-times"></i></a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header">
                <i class="fas fa-certificate text-blue-200"></i>
                <h2>{{ $judul }}</h2>
            </div>
            <div class="panel-body">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th style="min-width: 140px;">Nama</th>
                                @unless ($bisaMenilai)
                                    <th style="min-width: 100px;">Mentor</th>
                                @endunless
                                <th style="min-width: 95px;">Selesai Magang</th>
                                <th style="min-width: 115px;">Laporan Akhir</th>
                                <th style="min-width: 115px;">Sertifikat</th>
                                <th style="min-width: 95px;">Tanggal Terbit</th>
                                <th style="min-width: 200px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($interns as $intern)
                                @php
                                    $sertifikat = $intern->certificate;
                                    $terbit = $sertifikat && $sertifikat->issue_date->toDateString() <= $hariIni;
                                    $laporan = match ($intern->finalReport?->status) {
                                        'approved' => ['badge-approved', 'Disetujui'],
                                        'rejected' => ['badge-rejected', 'Ditolak'],
                                        null => ['bg-slate-100 text-slate-700', 'Belum mengirim'],
                                        default => ['badge-pending', $intern->finalReport->needs_revision ? 'Perlu revisi' : 'Menunggu dinilai'],
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <span style="font-weight: 600; font-size: 13px;">{{ $intern->name }}</span>
                                        <span style="display: block; font-size: 12px; color: #6b7280;">{{ $intern->institution }}{{ $intern->is_active ? '' : ' · Alumni' }}</span>
                                    </td>
                                    @unless ($bisaMenilai)
                                        <td>{{ $intern->mentor?->name ?? '—' }}</td>
                                    @endunless
                                    <td>{{ $intern->end_date?->locale('id')->translatedFormat('d M Y') ?? '—' }}</td>
                                    <td><span class="status-badge {{ $laporan[0] }}">{{ $laporan[1] }}</span></td>
                                    <td>
                                        @if (! $sertifikat)
                                            <span class="status-badge badge-rejected">Belum dinilai</span>
                                        @elseif ($terbit)
                                            <span class="status-badge badge-approved">Sudah terbit</span>
                                        @else
                                            <span class="status-badge badge-pending">Menunggu terbit</span>
                                        @endif
                                    </td>
                                    <td>{{ $sertifikat?->issue_date->locale('id')->translatedFormat('d M Y') ?? '—' }}</td>
                                    <td>
                                        @php($labelNilai = ! $sertifikat ? 'Isi Nilai' : ($terbit || ! $bisaMenilai ? 'Lihat Nilai' : 'Ubah Nilai'))
                                        <div class="aksi-baris">
                                            @if ($bisaMenilai)
                                                <a href="{{ route('mentor.certificates.create', ['intern_id' => $intern->id]) }}" title="{{ $labelNilai }}"
                                                    class="aksi {{ $sertifikat ? 'aksi--biru' : 'aksi--utama' }}">
                                                    <i class="fas {{ $terbit ? 'fa-eye' : 'fa-star' }}"></i> {{ $terbit ? 'Nilai' : $labelNilai }}
                                                </a>
                                            @elseif ($sertifikat)
                                                <a href="{{ route($rute . '.show', $sertifikat) }}" title="{{ $labelNilai }}" class="aksi aksi--biru"><i class="fas fa-eye"></i> Nilai</a>
                                            @else
                                                <span style="font-size: 12px; color: #6b7280;">Menunggu penilaian mentor</span>
                                            @endif
                                            @if ($sertifikat && $bisaCetak)
                                                <a href="{{ route($rute . '.print', $sertifikat) }}" target="_blank" title="Lihat Sertifikat (PDF)" class="aksi aksi--kuning"><i class="fas fa-certificate"></i> Sertifikat</a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $bisaMenilai ? 6 : 7 }}">
                                        <div class="empty-state">
                                            <i class="fas fa-certificate"></i>
                                            <p class="font-semibold">Tidak ada peserta</p>
                                            <p style="font-size:12px;">{{ request()->anyFilled(['search', 'status']) ? 'Tidak ada yang cocok dengan filter ini' : 'Peserta magang akan muncul di sini' }}</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div style="margin-top: 20px;">{{ $interns->links() }}</div>
            </div>
        </div>
    </div>
</div>
