{{--
    Penanda "hari ini libur" di halaman absensi. Tidak tampil pada hari kerja.
    :kantor (akun kampus) = [nama kantor => nama libur], karena mahasiswanya bisa tersebar di beberapa kantor.
--}}
@props(['kantor' => null])
@php
    $hariIni = \App\Services\TimeService::now();
    $perKantor = $kantor !== null && ! \App\Services\HolidayService::isWeekend($hariIni);
    $namaLibur = $perKantor ? null : \App\Services\HolidayService::getHolidayName($hariIni);
@endphp
@if ($namaLibur || ($perKantor && $kantor))
    <div {{ $attributes }} role="status"
        style="display:flex;align-items:center;gap:12px;padding:14px 18px;border-radius:14px;background:#fef3c7;border:1px solid #fcd34d;color:#92400e;">
        <i class="fas fa-calendar-day" aria-hidden="true"></i>
        <div>
            @if ($perKantor)
                <strong>Hari ini libur di:</strong>
                @foreach ($kantor as $nama => $libur)
                    <div>{{ $nama }}: {{ $libur }}</div>
                @endforeach
                <div style="font-size:.875rem;">Peserta di kantor tersebut tidak perlu absensi dan tidak dihitung Tidak Hadir.</div>
            @else
                <strong>Hari ini libur: {{ $namaLibur }}</strong>
                <div style="font-size:.875rem;">Tidak perlu absensi, dan tidak ada peserta yang dihitung Tidak Hadir.</div>
            @endif
        </div>
    </div>
@endif
