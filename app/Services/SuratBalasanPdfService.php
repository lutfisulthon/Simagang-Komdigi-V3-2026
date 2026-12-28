<?php

namespace App\Services;

use App\Models\Institusi;
use App\Models\Pengajuan;
use App\Models\PengajuanDetail;
use App\Models\Tenant;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use setasign\Fpdi\Tcpdf\Fpdi;

/**
 * PDF surat balasan pengajuan magang; dipakai bersama oleh admin, industri, dan kampus.
 * BBLSDM memakai template resminya. Kantor lain memakai kop dari profilnya dan penanda tangannya sendiri.
 */
class SuratBalasanPdfService
{
    public function __construct(private CertificatePdfService $sertifikat)
    {
    }

    public function response(Pengajuan $pengajuan): Response
    {
        abort_unless($pengajuan->suratBalasanTersedia(), 404, 'Surat balasan belum tersedia.');

        return response($this->render($pengajuan))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="surat_balasan.pdf"');
    }

    public function render(Pengajuan $pengajuan): string
    {
        $pengajuan->loadMissing(['details', 'institusi']);
        $kantor = $pengajuan->tenant;

        return ! $kantor || $kantor->kode === Tenant::KODE_PUSAT
            ? $this->suratPusat($pengajuan)
            : $this->suratKantor($pengajuan, $kantor);
    }

    /** Surat contoh dengan data palsu, memakai kop dan tanda tangan kantor ini. */
    public function contoh(Tenant $kantor): string
    {
        $pengajuan = (new Pengajuan)->forceFill([
            'nomor_surat_balasan' => '001/MAGANG/' . now()->year, 'no_surat' => '123/UN/' . now()->year,
            'tujuan_surat' => 'Dekan Fakultas Teknik', 'start_date' => now()->addMonth()->toDateString(),
            'end_date' => now()->addMonths(4)->toDateString(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $pengajuan->setRelation('institusi', (new Institusi)->forceFill(['nama_institusi' => 'Universitas Contoh', 'jenis_institusi' => 'kampus']));
        $pengajuan->setRelation('details', collect(['Nama Peserta Pertama', 'Nama Peserta Kedua'])
            ->map(fn ($nama) => (new PengajuanDetail)->forceFill(['nama' => $nama, 'jurusan' => 'Teknik Informatika'])));

        return $this->suratKantor($pengajuan, $kantor);
    }

    private function suratKantor(Pengajuan $pengajuan, Tenant $kantor): string
    {
        $pdf = new Fpdi();
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(20, 15, 20);
        $pdf->SetAutoPageBreak(true, 18);
        $pdf->AddPage();
        $this->kop($pdf, $kantor);

        $tanggal = fn ($t) => \Illuminate\Support\Carbon::parse($t)->timezone($kantor->zona_waktu)->locale('id')->translatedFormat('d F Y');
        // Tanggal magang tidak punya jam, jadi tidak digeser zona waktu.
        $hari = fn ($t) => \Illuminate\Support\Carbon::parse($t)->locale('id')->translatedFormat('d F Y');
        $kota = trim(preg_replace('/^(kota|kabupaten|kab\.?)\s+/i', '', (string) $kantor->kota_kabupaten));

        $pdf->SetFont('helvetica', '', 11);
        $pdf->setCellHeightRatio(1.4);
        $pdf->Cell(0, 6, ($kota !== '' ? "{$kota}, " : '') . $tanggal($pengajuan->updated_at), 0, 1, 'R');
        foreach (['Nomor' => $pengajuan->nomor_surat_balasan ?: '-', 'Sifat' => 'Biasa', 'Hal' => 'Balasan Surat Permohonan Magang/PKL'] as $label => $isi) {
            $pdf->MultiCell(18, 6, $label, 0, 'L', false, 0);
            $pdf->MultiCell(4, 6, ':', 0, 'L', false, 0);
            $pdf->MultiCell(0, 6, $isi, 0, 'L');
        }

        $institusi = $pengajuan->institusi;
        $asal = ($institusi?->jenis_institusi !== 'sekolah' && $institusi?->fakultas ? "Fakultas {$institusi->fakultas} " : '') . $institusi?->nama_institusi;
        $pdf->Ln(6);
        foreach (array_filter(['Kepada Yth.', $pengajuan->tujuan_surat, $asal, 'di Tempat']) as $baris) {
            $pdf->MultiCell(0, 6, $baris, 0, 'L');
        }

        $nomor = $pengajuan->no_surat ? " No. {$pengajuan->no_surat}" : '';
        $periode = $pengajuan->start_date && $pengajuan->end_date
            ? " pada tanggal {$hari($pengajuan->start_date)} sampai dengan {$hari($pengajuan->end_date)}" : '';
        $kontak = implode(' atau ', array_filter([$kantor->nomor_telepon, $kantor->email]));

        $pdf->Ln(4);
        $pdf->setCellHeightRatio(1.6);
        foreach (array_filter([
            "Sehubungan dengan Surat Permohonan Izin Magang{$nomor} tanggal {$tanggal($pengajuan->created_at)} yang diajukan oleh mahasiswa/siswa dari instansi Bapak/Ibu kepada kami, dengan ini kami menyampaikan bahwa permohonan tersebut dapat kami setujui.",
            "Bersama surat ini kami memberikan izin kepada mahasiswa/siswa yang namanya terlampir untuk melaksanakan kegiatan magang di {$kantor->nama_tenant}{$periode}.",
            $kontak ? "Untuk informasi lebih lanjut, Bapak/Ibu dapat menghubungi kami melalui {$kontak}." : null,
            'Demikian surat balasan ini dibuat. Atas perhatian dan kerja samanya, kami ucapkan terima kasih.',
        ]) as $paragraf) {
            // Baris baru di akhir mencegah TCPDF merenggangkan baris terakhir paragraf rata kanan-kiri.
            $pdf->MultiCell(0, 0, $paragraf . "\n", 0, 'J');
            $pdf->Ln(3);
        }

        // Jabatan, tanda tangan, dan nama tidak boleh terpisah halaman.
        if ($pdf->GetY() > 297 - 18 - 58) {
            $pdf->AddPage();
        }
        $pdf->Ln(5);
        $pdf->setCellHeightRatio(1.3);
        $pdf->MultiCell(80, 6, $kantor->surat_jabatan_ttd, 0, 'C', false, 1, 110);
        $y = $pdf->GetY() + 1;
        $gambar = $this->sertifikat->gambar(Storage::disk('local')->path($kantor->surat_ttd));
        if ($gambar) {
            $pdf->Image($gambar, 125, $y, 50, 25, '', '', '', false, 300, '', false, false, 0, 'CM');
        }
        $pdf->SetFont('helvetica', 'BU', 11);
        $pdf->MultiCell(80, 6, $kantor->surat_nama_ttd, 0, 'C', false, 1, 110, $y + 26);

        $this->lampiran($pdf, $pengajuan, $kantor);

        return $pdf->Output('surat_balasan.pdf', 'S');
    }

    private function kop(Fpdi $pdf, Tenant $kantor): void
    {
        $path = $kantor->logo ? Storage::disk('public')->path($kantor->logo) : null;
        $logo = $path && is_file($path) ? $this->sertifikat->gambar($path) : null;
        if ($logo) {
            $pdf->Image($logo, 20, 13, 28, 22, '', '', '', false, 300, '', false, false, 0, 'CM');
        }

        // Ruang kanan dikosongkan selebar logo supaya nama kantor tetap di tengah halaman.
        [$x, $lebar] = $logo ? [50, 110] : [20, 170];
        $pdf->setCellHeightRatio(1.2);
        $pdf->SetFont('helvetica', 'B', 15);
        $pdf->MultiCell($lebar, 0, $kantor->nama_tenant, 0, 'C', false, 1, $x, 14);
        $pdf->SetFont('helvetica', '', 9);
        $kontak = implode('  |  ', array_filter([$kantor->nomor_telepon ? "Telp. {$kantor->nomor_telepon}" : null, $kantor->email]));
        foreach (array_filter([implode(', ', array_filter([$kantor->alamat, $kantor->kota_kabupaten])), $kontak]) as $baris) {
            $pdf->MultiCell($lebar, 0, $baris, 0, 'C', false, 1, $x);
        }

        $y = max($pdf->GetY(), $logo ? 35 : 0) + 3;
        $pdf->SetLineWidth(0.8);
        $pdf->Line(20, $y, 190, $y);
        $pdf->SetLineWidth(0.2);
        $pdf->Line(20, $y + 1.2, 190, $y + 1.2);
        $pdf->SetY($y + 6);
    }

    private function lampiran(Fpdi $pdf, Pengajuan $pengajuan, Tenant $kantor): void
    {
        $pdf->AddPage();
        $this->kop($pdf, $kantor);
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->Cell(0, 8, 'Daftar Nama Peserta Magang/PKL', 0, 1, 'C');
        $pdf->Ln(3);

        $baris = $pengajuan->details->values()->map(fn ($d, $i) => '<tr nobr="true"><td width="8%" align="center">' . ($i + 1) . '</td>'
            . '<td width="52%">' . e($d->nama) . '</td><td width="40%">' . e($d->jurusan ?: '-') . '</td></tr>')->implode('');
        $pdf->SetFont('helvetica', '', 11);
        $pdf->setCellHeightRatio(1.3);
        // thead diulang TCPDF di halaman berikutnya bila pesertanya banyak.
        $pdf->writeHTML('<table border="1" cellpadding="4"><thead><tr style="font-weight:bold;"><th width="8%" align="center">No</th>'
            . '<th width="52%" align="center">Nama</th><th width="40%" align="center">Jurusan</th></tr></thead><tbody>' . $baris . '</tbody></table>');
    }

    /** Surat resmi BBLSDM: isi ditulis di atas template PDF-nya. */
    private function suratPusat(Pengajuan $pengajuan): string
    {
        $pdf = new Fpdi();

        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        // Load template
        $templatePath = storage_path('app/public/balasan_surat/template_balasanSurat.pdf');
        $pdf->setSourceFile($templatePath);

        $pdf->AddPage();
        $tpl = $pdf->importPage(1);
        $pdf->useTemplate($tpl, 0, 0, 210);

        $pdf->SetFont('Helvetica', '', 12);

        // Nomor surat
         $pdf->SetXY(43.8, 57.8);
        $pdf->Write(0, $pengajuan->nomor_surat_balasan ?? '-');

        //Tanggal
        $tanggalSurat= $pengajuan->updated_at;
        $pdf->SetXY(146, 57.8);
        $pdf->Write(0, "Makassar, " . $tanggalSurat->translatedFormat('d'). ' ' . bulanSingkat($tanggalSurat) . ' ' . $tanggalSurat->translatedFormat('Y')) ;

        // Tujuan surat
        $pdf->SetXY(18, 87.5); 
        $pdf->Write(0, $pengajuan->tujuan_surat);

        // Institusi
         $pdf->SetXY(18, 94.7); 
        if ($pengajuan->institusi->jenis_institusi === 'sekolah') {
            $pdf->Write(0, $pengajuan->institusi->nama_institusi );
        } else {
            $pdf->Write(0, "Fakultas ". $pengajuan->institusi->fakultas . " " . $pengajuan->institusi->nama_institusi);
        }

        // isi
       $tanggal = $pengajuan->created_at;

        $teks = "Sehubungan dengan Surat Permohonan Izin Magang No. {$pengajuan->no_surat} "
            . "tanggal "
            . $tanggal->translatedFormat('d') . ' ' . bulanSingkat($tanggal) . ' ' . $tanggal->translatedFormat('Y')
            . " yang diajukan oleh mahasiswa/siswa dari instansi Bapak/Ibu kepada kami, "
            . "dengan ini kami menyampaikan bahwa permohonan tersebut dapat kami setujui.";

        $pdf->SetFont('Helvetica', '', 12);
        $pdf->setCellHeightRatio(1.8);

        // paragraf
        $pdf->SetXY(18, 114);
        $pdf->MultiCell(173.3, 0, $teks, 0, 'J');

        // ttd
        $pdf->Image(
            storage_path('app/public/images/ttd_baru5.png'),
            117.5,
            226.2,
            80,
            50
        );
            
        // halaman 2
        $pdf->AddPage();
        $tpl2 = $pdf->importPage(2);
        $pdf->useTemplate($tpl2, 0, 0, 210);

        // TABEL
        $pdf->SetFont('Helvetica', '', 12);

        // posisi awal tabel
        $startY = 77;
        $pdf->SetXY(24, $startY);

        // lebar kolom 
        $wNo = 12;
        $wNama = 86;
        $wJurusan = 65;

        // ================= HEADER =================
        $pdf->SetFont('Helvetica', 12);
        $pdf->SetX(24); 
        $pdf->Cell($wNo, 8, 'No', 1, 0, 'C');
        $pdf->Cell($wNama, 8, 'Nama', 1, 0, 'C');
        $pdf->Cell($wJurusan, 8, 'Jurusan', 1, 1, 'C');

        // ================= ISI =================
        $pdf->SetFont('Helvetica', '', 12);

        $no = 1;
        foreach ($pengajuan->details as $detail) {

            $pdf->SetX(24); 

            $pdf->Cell($wNo, 7, $no++, 1, 0, 'C');
            $pdf->Cell($wNama, 7, ' ' . $detail->nama, 1);
            $pdf->Cell($wJurusan, 7, ' ' . $detail->jurusan ?? '-', 1);
            
            $pdf->Ln();
        }

        return $pdf->Output('surat_balasan.pdf', 'S');
    }
}
