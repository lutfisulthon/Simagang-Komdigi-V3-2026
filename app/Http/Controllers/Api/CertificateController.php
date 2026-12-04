<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesIntern;
use App\Http\Controllers\Controller;
use App\Models\Certificate;
use App\Services\CertificatePdfService;
use Illuminate\Http\Request;

/**
 * Sertifikat magang milik peserta (API mobile). Nilai dan PDF baru bisa
 * dilihat setelah tanggal terbit, sama dengan aturan Intern\CertificateController di web.
 */
class CertificateController extends Controller
{
    use ResolvesIntern;

    public function show(Request $request)
    {
        $intern = $this->currentIntern($request);
        $certificate = Certificate::with('score')->where('intern_id', $intern->id)->latest()->first();

        if (!$certificate) {
            return response()->json([
                'success' => true,
                'data' => null,
                'message' => 'Sertifikat belum dibuat oleh mentor.',
            ]);
        }

        $released = $this->isReleased($certificate);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $certificate->id,
                'certificate_number' => $certificate->certificate_number,
                'issue_date' => $certificate->issue_date?->toDateString(),
                'is_released' => $released,
                // Nilai disembunyikan sampai sertifikat terbit (selama itu mentor masih bisa mengubahnya).
                'score' => $released && $certificate->score ? [
                    'discipline_attendance' => $certificate->score->discipline_attendance,
                    'responsibility' => $certificate->score->responsibility,
                    'teamwork_communication' => $certificate->score->teamwork_communication,
                    'technical_skill' => $certificate->score->technical_skill,
                    'work_ethic' => $certificate->score->work_ethic,
                    'initiative_creativity' => $certificate->score->initiative_creativity,
                    'micro_skill' => $certificate->score->micro_skill,
                    'average' => $certificate->score->average,
                ] : null,
                'download_url' => $released ? url('api/certificate/' . $certificate->id . '/download') : null,
            ],
        ]);
    }

    /** PDF sertifikat (application/pdf). */
    public function download(Request $request, $id, CertificatePdfService $pdf)
    {
        $intern = $this->currentIntern($request);
        $certificate = Certificate::whereKey($id)->where('intern_id', $intern->id)->first();

        if (!$certificate) {
            return response()->json(['success' => false, 'message' => 'Sertifikat tidak ditemukan.'], 404);
        }

        if (!$this->isReleased($certificate)) {
            return response()->json(['success' => false, 'message' => 'Sertifikat belum diterbitkan.'], 403);
        }

        return $pdf->response($certificate)
            ->header('Content-Disposition', 'inline; filename="Sertifikat-' . $certificate->certificate_number . '.pdf"');
    }

    private function isReleased(Certificate $certificate): bool
    {
        return $certificate->issue_date && !$certificate->issue_date->copy()->startOfDay()->isFuture();
    }
}
