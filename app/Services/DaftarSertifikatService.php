<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;

/** Daftar peserta beserta status sertifikatnya, dipakai menu Sertifikat mentor dan industri. */
class DaftarSertifikatService
{
    /**
     * Status: belum dinilai, menunggu tanggal terbit, atau terbit.
     *
     * @param  callable  $peserta  mengembalikan query Intern baru yang sudah dibatasi ke peserta milik akun ini
     * @return array{interns: \Illuminate\Contracts\Pagination\LengthAwarePaginator, jumlah: array<string, int>, hariIni: string, bisaCetak: bool}
     */
    public function data(callable $peserta, Request $request, ?int $tenantId): array
    {
        $hariIni = now()->toDateString();

        $saring = [
            'belum' => fn ($q) => $q->whereDoesntHave('certificate'),
            'menunggu' => fn ($q) => $q->whereHas('certificate', fn ($c) => $c->whereDate('issue_date', '>', $hariIni)),
            'terbit' => fn ($q) => $q->whereHas('certificate', fn ($c) => $c->whereDate('issue_date', '<=', $hariIni)),
        ];

        $interns = $peserta()
            ->with(['user', 'mentor', 'certificate', 'finalReport'])
            ->when($request->filled('search'), fn ($q) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', '%' . $request->input('search') . '%')))
            ->tap($saring[$request->input('status')] ?? fn ($q) => $q)
            ->withExists('certificate')
            ->orderBy('certificate_exists')
            ->orderBy(User::select('name')->whereColumn('users.id', 'interns.user_id'))
            ->paginate(20)
            ->withQueryString();

        $kantor = Tenant::find($tenantId);

        return [
            'interns' => $interns,
            'jumlah' => array_map(fn ($f) => $peserta()->tap($f)->count(), $saring),
            'hariIni' => $hariIni,
            'bisaCetak' => ! $kantor || $kantor->kode === Tenant::KODE_PUSAT || $kantor->sertifikatSiap(),
        ];
    }
}
