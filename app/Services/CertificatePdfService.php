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

    /** @param  array{template: ?string, ttd: ?string, kantor?: Tenant}|null  $berkas  kosong = berkas milik kantor sertifikat ini */
    public function render(Certificate $certificate, ?array $berkas = null): string
    {
        $certificate->loadMissing(['intern', 'score']);
        $berkas ??= $this->berkas(Tenant::find($certificate->tenant_id));

        $pdf = new Fpdi();
        $pdf->SetAutoPageBreak(false);

        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        // Diisi hanya untuk desain bawaan: identitas kantor dicetak sistem, bukan bagian dari PDF.
        $kantor = $berkas['kantor'] ?? null;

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
        $pdf->AddFont('poppins', 'B', resource_path('fonts/tcpdf/poppinsb.php'));

        $pdf->SetFont('poppinsb', '', 28);

        // Nama Intern
        $pdf->SetXY(0, 87);
        $pdf->Cell(297, 10, $certificate->intern->name, 0, 0, 'C');

        // durasi magang
        $pdf->SetTextColor(64, 64, 64);
        $pdf->SetFont('poppins', '', 12);
        $start = $certificate->intern->start_date;
        $end   = $certificate->intern->end_date;
        // Magang lintas tahun: tahun mulai ikut ditulis supaya periodenya jelas.
        $tahunMulai = $start->year === $end->year ? '' : ' ' . $start->year;

        $duration1 =
            $start->translatedFormat('d') . ' ' . bulanSingkat($start) . $tahunMulai .
            ' s/d ' .
            $end->translatedFormat('d') . ' ' . bulanSingkat($end) . ' ' .
            $end->translatedFormat('Y');

        if ($kantor) {
            $this->isiBawaan($pdf, $kantor, $berkas['ttd'], $duration1, $certificate->issue_date->locale('id')->translatedFormat('d F Y'));
        } else {
            $pdf->SetXY(215, 106);
            $pdf->Write(0, $duration1);

            // Tanggal
            $pdf->SetFont('Helvetica', '', 12);
            $pdf->SetXY(143, 142.6);
            $pdf->Write(0, $certificate->issue_date->locale('id')->translatedFormat('d F Y'));

            if ($berkas['ttd']) {
                $pdf->Image($this->gambar($berkas['ttd']), 140, 152, 20, 20);
            } else {
                $pdf->Rect(140, 152, 20, 20);
            }
        }


        /** HALAMAN 2 **/
        if ($pageCount >= 2) {
            $pdf->AddPage('L');
            if ($berkas['template']) {
                $pdf->useTemplate($pdf->importPage(2), 0, 0, 297);
            }

            if ($kantor) {
                $this->logo($pdf, $kantor, 25);
                $pdf->SetFont('poppinsb', '', 12);
                $pdf->SetXY(27, 53);
                $pdf->Cell(188, 7, 'Magang ' . $kantor->nama_tenant, 0, 0, 'L', false, '', 1);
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
                $start->translatedFormat('d') . ' ' . bulanSingkat($start) . $tahunMulai .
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

    /** Bagian halaman 1 yang berbeda tiap kantor pada desain bawaan. */
    private function isiBawaan(Fpdi $pdf, Tenant $kantor, string $ttd, string $durasi, string $tanggal): void
    {
        $this->logo($pdf, $kantor, 16);

        $nama = e($kantor->nama_tenant);
        $pdf->SetFont('poppins', '', 12);
        $pdf->setCellHeightRatio(1.5);
        $pdf->writeHTMLCell(245, 0, 26, 104.5, "telah menyelesaikan <b>Kegiatan Magang</b> di <b>{$nama}</b> pada tanggal {$durasi} "
            . "dengan baik, serta menjalankan tugas dan tanggung jawab sesuai arahan pembimbing lapangan dan ketentuan yang berlaku di lingkungan {$nama}",
            0, 1, false, true, 'C');

        $kota = trim(preg_replace('/^(kota|kabupaten|kab\.?)\s+/i', '', (string) $kantor->kota_kabupaten));
        $tengah = function (float $y, string $teks, string $font, float $ukuran, string $gaya = '') use ($pdf) {
            $pdf->SetFont($font, $gaya, $ukuran);
            $pdf->SetXY(48, $y);
            $pdf->Cell(201, 6, $teks, 0, 0, 'C', false, '', 1); // teks panjang dirapatkan, tidak keluar halaman
        };

        $tengah(142, ($kota !== '' ? "{$kota}, " : '') . $tanggal, 'poppins', 12);
        $pdf->Image($this->gambar($ttd), 123.5, 150, 50, 23, '', '', '', false, 300, '', false, false, 0, 'CM');
        $tengah(174, $kantor->sertifikat_nama_ttd, 'poppinsb', 12, 'U');
        $tengah(180, $kantor->sertifikat_jabatan_ttd, 'poppins', 10);
    }

    /**
     * Gambar siap cetak untuk TCPDF. JPG dipakai apa adanya; PNG/WebP dikecilkan ke 800 piksel dulu karena
     * TCPDF mengolah transparansinya per piksel dan gambar besar menghabiskan memori. Null bila tidak terbaca.
     */
    private function gambar(string $path): ?string
    {
        $info = @getimagesize($path);
        if (! $info || $info[2] === IMAGETYPE_JPEG) {
            return $info ? $path : null;
        }

        // 4 byte per piksel; lewat dari ini PHP bisa kehabisan memori hanya untuk membukanya.
        [$lebar, $tinggi] = $info;
        $asal = $lebar * $tinggi <= 16_000_000 ? @imagecreatefromstring((string) file_get_contents($path)) : false;
        if (! $asal) {
            return null;
        }

        $skala = min(1, 800 / max($lebar, $tinggi));
        $w = max(1, (int) round($lebar * $skala));
        $h = max(1, (int) round($tinggi * $skala));
        $kecil = imagecreatetruecolor($w, $h);
        imagealphablending($kecil, false);
        imagesavealpha($kecil, true);
        imagecopyresampled($kecil, $asal, 0, 0, 0, 0, $w, $h, $lebar, $tinggi);

        ob_start();
        imagepng($kecil);

        return '@' . ob_get_clean();
    }

    /** Logo kantor di tengah atas; tanpa logo yang terbaca, nama kantor yang ditulis. */
    private function logo(Fpdi $pdf, Tenant $kantor, float $y): void
    {
        $path = $kantor->logo ? Storage::disk('public')->path($kantor->logo) : null;

        $gambar = $path && is_file($path) ? $this->gambar($path) : null;

        if ($gambar) {
            $pdf->Image($gambar, 108.5, $y, 80, 22, '', '', '', false, 300, '', false, false, 0, 'CM');

            return;
        }

        $pdf->SetFont('poppinsb', '', 18);
        $pdf->SetXY(48, $y + 6);
        $pdf->Cell(201, 10, $kantor->nama_tenant, 0, 0, 'C', false, '', 1);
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
     * BBLSDM memakai berkasnya sendiri. Kantor lain memakai desain bawaan yang netral atau PDF-nya sendiri,
     * dan selalu wajib mengunggah tanda tangan: sertifikatnya tidak boleh terbit atas nama BBLSDM.
     *
     * @return array{template: string, ttd: string, kantor?: Tenant}
     */
    private function berkas(?Tenant $tenant): array
    {
        if (! $tenant || $tenant->kode === Tenant::KODE_PUSAT) {
            return [
                'template' => storage_path('app/public/certificates/SertifikatMagang.pdf'),
                'ttd' => storage_path('app/public/images/ttd.jpg'),
            ];
        }

        if (! $tenant->sertifikatSiap()) {
            throw new SertifikatBelumSiapException;
        }

        $disk = Storage::disk('local');

        if ($tenant->sertifikat_jenis !== 'sendiri') {
            return ['template' => resource_path('sertifikat/bawaan.pdf'), 'ttd' => $disk->path($tenant->sertifikat_ttd), 'kantor' => $tenant];
        }

        return ['template' => $disk->path($tenant->sertifikat_template), 'ttd' => $disk->path($tenant->sertifikat_ttd)];
    }
}
