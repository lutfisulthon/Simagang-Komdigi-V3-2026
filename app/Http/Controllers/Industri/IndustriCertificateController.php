<?php

namespace App\Http\Controllers\Industri;

use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Models\Intern;
use App\Models\Tenant;
use App\Services\CertificatePdfService;
use App\Services\DaftarSertifikatService;
use Illuminate\Http\Request;

/** Sertifikat peserta kantor ini, hanya untuk dilihat. Nilainya diisi mentor. */
class IndustriCertificateController extends Controller
{
    public function index(Request $request, DaftarSertifikatService $daftar)
    {
        $kantorId = $this->kantorId();

        return view('industri.certificate.index', $daftar->data(fn () => Intern::query()->where('interns.tenant_id', $kantorId), $request, $kantorId));
    }

    public function show(Certificate $certificate)
    {
        $this->pastikanMilikKantor($certificate);
        $certificate->load(['intern.finalReport', 'score']);

        return view('institusi.certificate.show', [
            'certificate' => $certificate,
            'kembali' => route('industri.certificates.index'),
            'cetak' => Tenant::find($this->kantorId())?->sertifikatSiap() ? route('industri.certificates.print', $certificate) : null,
        ]);
    }

    public function print(Certificate $certificate, CertificatePdfService $pdf)
    {
        $this->pastikanMilikKantor($certificate);

        return $pdf->response($certificate);
    }

    private function kantorId(): int
    {
        return Tenant::currentId() ?? abort(404);
    }

    private function pastikanMilikKantor(Certificate $certificate): void
    {
        abort_unless((int) $certificate->intern?->tenant_id === $this->kantorId(), 403);
    }
}
