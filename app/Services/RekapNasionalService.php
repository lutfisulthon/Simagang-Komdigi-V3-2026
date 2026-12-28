<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Industri;
use App\Models\Institusi;
use App\Models\Intern;
use App\Models\Lowongan;
use App\Models\Mentor;
use App\Models\Tenant;
use App\Support\KantorDilihat;

/** Angka lintas kantor untuk dashboard super admin ("Semua kantor"). */
class RekapNasionalService
{
    /** @return array{total: array<string, int>, kantor: \Illuminate\Support\Collection} */
    public function data(): array
    {
        return Tenant::tanpaPenyaring(function () {
            $kantor = $this->perKantor();
            $industri = Industri::whereKeyNot(Tenant::industriPusat()?->id ?? 0)->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
            $institusi = Institusi::where('status', 'disetujui')->selectRaw('jenis_institusi, COUNT(*) as n')->groupBy('jenis_institusi')->pluck('n', 'jenis_institusi');

            return [
                'total' => [
                    'industri' => (int) ($industri['disetujui'] ?? 0),
                    'industri_menunggu' => (int) ($industri['pending'] ?? 0),
                    'institusi' => (int) $institusi->sum(),
                    'kampus' => (int) ($institusi['kampus'] ?? 0),
                    'sekolah' => (int) ($institusi['sekolah'] ?? 0),
                    'mentor' => Mentor::where('is_active', true)->count(),
                    'aktif' => Intern::where('is_active', true)->count(),
                    'tanpa_mentor' => Intern::where('is_active', true)->whereNull('mentor_id')->count(),
                    'alumni' => Intern::where('is_active', false)->count(),
                    'lowongan' => $this->lowonganDibuka()->count(),
                    'kuota' => (int) $this->lowonganDibuka()->sum('kuota_peserta'),
                    'sertifikat' => Certificate::whereDate('issue_date', '<=', TimeService::now()->toDateString())->count(),
                    'kantor' => $kantor->count(),
                    'kota' => $kantor->pluck('kota')->filter()->unique()->count(),
                ],
                'kantor' => $kantor,
            ];
        });
    }

    /** Satu baris per kantor, peserta aktif terbanyak di atas. */
    private function perKantor(): \Illuminate\Support\Collection
    {
        $hitung = fn ($query) => $query->selectRaw('tenant_id, COUNT(*) as n')->groupBy('tenant_id')->pluck('n', 'tenant_id');

        $aktif = $hitung(Intern::where('is_active', true));
        $tanpaMentor = $hitung(Intern::where('is_active', true)->whereNull('mentor_id'));
        $alumni = $hitung(Intern::where('is_active', false));
        $mentor = $hitung(Mentor::where('is_active', true));
        $lowongan = $hitung($this->lowonganDibuka());
        $industri = Industri::whereNotNull('tenant_id')->get(['tenant_id', 'kota_kabupaten', 'is_active'])->keyBy('tenant_id');

        return KantorDilihat::daftar()->map(fn ($nama, $id) => (object) [
            'id' => $id,
            'nama' => $nama,
            'kota' => $industri->get($id)?->kota_kabupaten,
            'nonaktif' => (bool) $industri->get($id)?->dinonaktifkan(),
            'mentor' => (int) ($mentor[$id] ?? 0),
            'aktif' => (int) ($aktif[$id] ?? 0),
            'tanpa_mentor' => (int) ($tanpaMentor[$id] ?? 0),
            'alumni' => (int) ($alumni[$id] ?? 0),
            'lowongan' => (int) ($lowongan[$id] ?? 0),
        ])->sortBy([['aktif', 'desc'], ['nama', 'asc']])->values();
    }

    private function lowonganDibuka()
    {
        return Lowongan::where('status', 'dibuka')->where('status_verifikasi', 'disetujui');
    }
}
