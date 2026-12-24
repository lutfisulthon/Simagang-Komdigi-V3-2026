{{--
    Pilihan divisi lowongan: Tim/Bagian milik kantor yang sedang aktif, bukan ketikan bebas.
    Props: $teams (Team[]), $lowongan (saat edit), $urlTim (halaman tambah Tim/Bagian).
    Lowongan lama yang divisinya diketik manual dicocokkan lewat nama; bila tidak ada yang cocok, minta pilih ulang.
--}}
@props(['teams', 'lowongan' => null, 'urlTim'])

@php
    $cocok = $lowongan
        ? ($teams->firstWhere('id', $lowongan->team_id)
            ?? $teams->first(fn ($t) => mb_strtolower(trim($t->name)) === mb_strtolower(trim((string) $lowongan->divisi))))
        : null;
    $terpilih = (string) old('team_id', $cocok?->id);
@endphp

<div>
    <label class="form-label" for="divisi">Divisi (Tim/Bagian)</label>
    <select name="team_id" id="divisi" class="form-input" required @disabled($teams->isEmpty())>
        <option value="">Pilih Tim/Bagian</option>
        @foreach ($teams as $team)
            <option value="{{ $team->id }}" @selected($terpilih === (string) $team->id)>{{ $team->name }}</option>
        @endforeach
    </select>
    @error('team_id')
        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
    @enderror
    @if ($teams->isEmpty())
        <p class="text-sm text-gray-600 mt-1">
            Kantor Anda belum punya Tim/Bagian.
            <a href="{{ $urlTim }}" class="font-semibold text-indigo-600 hover:underline">Tambah Tim/Bagian dulu</a>
        </p>
    @elseif ($lowongan && ! $cocok && filled($lowongan->divisi))
        <p class="text-sm text-gray-600 mt-1">Divisi sebelumnya "{{ $lowongan->divisi }}" tidak ada di daftar Tim/Bagian. Pilih salah satu di atas.</p>
    @endif
</div>
