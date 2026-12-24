<?php

namespace App\Services;

use App\Exceptions\SertifikatBelumSiapException;
use App\Models\Certificate;
use App\Models\CertificateScore;
use App\Models\Intern;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Tcpdf\Fpdi;

/** Membuat PDF sertifikat magang dari template; dipakai bersama oleh admin, mentor, dan intern. */
class CertificatePdfService
{
    public function response(Certificate $certificate): Response
    {
        return response($this->render($certificate))
            ->header('Content-Type', 'application/pdf');
    }

    /** @param  array{template: ?string, ttd: ?string}|null  $berkas  kosong = berkas milik kantor sertifikat ini */
    public function render(Certificate $certificate, ?array $berkas = null): string
    {
        $certificate->loadMissing(['intern', 'score']);
        $berkas ??= $this->berkas(Tenant::find($certificate->tenant_id));

        $pdf = new Fpdi();
        $pdf->SetAutoPageBreak(false);

        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        // Tanpa template (panduan posisi teks): dua halaman kosong.
        $pageCount = $berkas['template'] ? $pdf->setSourceFile($berkas['template']) : 2;

        /** HALAMAN 1 **/
        $pdf->AddPage('L');
        if ($berkas['template']) {
            $pdf->useTemplate($pdf->importPage(1), 0, 0, 297); // A4 landscape
        }

        // Font Poppins disimpan di repo (bukan vendor/) agar tidak hilang saat composer install.
        foreach (['poppinsb', 'poppins', 'poppinsextralight'] as $font) {
            $pdf->AddFont($font, '', resource_path("fonts/tcpdf/{$font}.php"));
        }

        $pdf->SetFont('poppinsb', '', 28);

        // Nama Intern
        $pdf->SetXY(0, 87);
        $pdf->Cell(297, 10, $certificate->intern->name, 0, 0, 'C');

        // durasi magang
        $pdf->SetTextColor(64, 64, 64);
        $pdf->SetFont('poppins', '', 12);
        $start = $certificate->intern->start_date;
        $end   = $certificate->intern->end_date;

        $duration1 =
            $start->translatedFormat('d') . ' ' . bulanSingkat($start) .
            ' s/d ' .
            $end->translatedFormat('d') . ' ' . bulanSingkat($end) . ' ' .
            $end->translatedFormat('Y');

        $pdf->SetXY(215, 106);
        $pdf->Write(0, $duration1);


        // Tanggal
        $pdf->SetFont('Helvetica', '', 12);
        $pdf->SetXY(143, 142.6);
        $pdf->Write(0, $certificate->issue_date->translatedFormat('d F Y'));

        if ($berkas['ttd']) {
            $pdf->Image($berkas['ttd'], 140, 152, 20, 20);
        } else {
            $pdf->Rect(140, 152, 20, 20);
        }


        /** HALAMAN 2 **/
        if ($pageCount >= 2) {
            $pdf->AddPage('L');
            if ($berkas['template']) {
                $pdf->useTemplate($pdf->importPage(2), 0, 0, 297);
            }

            $pdf->SetFont('poppins', '', 12);

            // IDENTITAS
            $pdf->SetXY(70, 63.5);
            $pdf->Write(0, $certificate->intern->name);

            $pdf->SetXY(70, 69.9);
            $pdf->Write(0, $certificate->intern->institution);

            $pdf->SetXY(70, 76.3);
            $pdf->Write(0, $certificate->intern->major);

            $start = $certificate->intern->start_date;
            $end   = $certificate->intern->end_date;

            $duration =
                $start->translatedFormat('d') . ' ' . bulanSingkat($start) .
                ' - ' .
                $end->translatedFormat('d') . ' ' . bulanSingkat($end) . ' ' .
                $end->translatedFormat('Y');

            $pdf->SetXY(70, 82.7);
            $pdf->Write(0, $duration);



            // ===== NILAI =====
            $startY = 103;
            $gap = 7.5;

            $pdf->SetXY(168, $startY);
            $pdf->Write(0, scoreToGrade($certificate->score->discipline_attendance));

            $pdf->SetXY(168, $startY + $gap);
            $pdf->Write(0, scoreToGrade($certificate->score->responsibility));

            $pdf->SetXY(168, $startY + ($gap * 2));
            $pdf->Write(0, scoreToGrade($certificate->score->teamwork_communication));

            $pdf->SetXY(168, $startY + ($gap * 3));
            $pdf->Write(0, scoreToGrade($certificate->score->technical_skill));

            $pdf->SetXY(168, $startY + ($gap * 4));
            $pdf->Write(0, scoreToGrade($certificate->score->work_ethic));

            $pdf->SetXY(168, $startY + ($gap * 5));
            $pdf->Write(0, scoreToGrade($certificate->score->initiative_creativity));


            $pdf->SetXY(136, $startY + ($gap * 5.9));
            $pdf->Write(0, 'Telah menyelesaikan ' . $certificate->score->micro_skill . ' Micro Skill');
        }

        // Argumen pertama TCPDF::Output adalah nama file; 'S' harus di argumen kedua agar PDF dikembalikan sebagai string.
        return $pdf->Output('sertifikat.pdf', 'S');
    }

    /** Sertifikat contoh dengan data palsu: memakai berkas kantor, atau halaman kosong bila $tenant null. */
    public function contoh(?Tenant $tenant): string
    {
        $intern = (new Intern)->forceFill([
            'institution' => 'Universitas Contoh', 'major' => 'Teknik Informatika',
            'start_date' => now()->subMonths(3), 'end_date' => now(),
        ]);
        $intern->setRelation('user', (new User)->forceFill(['name' => 'Nama Peserta Magang']));

        $certificate = (new Certificate)->forceFill(['issue_date' => now()]);
        $certificate->setRelation('intern', $intern);
        $certificate->setRelation('score', (new CertificateScore)->forceFill([
            'discipline_attendance' => 90, 'responsibility' => 90, 'teamwork_communication' => 90,
            'technical_skill' => 90, 'work_ethic' => 90, 'initiative_creativity' => 90, 'micro_skill' => 5,
        ]));

        return $this->render($certificate, $tenant ? $this->berkas($tenant) : ['template' => null, 'ttd' => null]);
    }

    /** FPDI tidak bisa membaca sebagian PDF (terenkripsi atau kompresi versi baru), jadi dicek saat diunggah. */
    public function templateTerbaca(string $path): bool
    {
        try {
            $pdf = new Fpdi();
            $pdf->setSourceFile($path);
            $pdf->importPage(1);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * BBLSDM memakai berkas bawaan. Kantor lain wajib punya berkas sendiri: sertifikatnya tidak boleh terbit
     * dengan template dan tanda tangan BBLSDM.
     *
     * @return array{template: string, ttd: string}
     */
    private function berkas(?Tenant $tenant): array
    {
        if (! $tenant || $tenant->kode === Tenant::KODE_PUSAT) {
            return [
                'template' => storage_path('app/public/certificates/SertifikatMagang.pdf'),
                'ttd' => storage_path('app/public/images/ttd.jpg'),
            ];
        }

        $disk = Storage::disk('local');

        foreach ([$tenant->sertifikat_template, $tenant->sertifikat_ttd] as $path) {
            if (! $path || ! $disk->exists($path)) {
                throw new SertifikatBelumSiapException;
            }
        }

        return ['template' => $disk->path($tenant->sertifikat_template), 'ttd' => $disk->path($tenant->sertifikat_ttd)];
    }
}
