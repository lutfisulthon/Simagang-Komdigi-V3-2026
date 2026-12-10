<?php

namespace Database\Seeders;

use App\Models\Certificate;
use App\Models\CertificateScore;
use App\Models\FinalReport;
use App\Models\Intern;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh untuk menu "Nilai" (sertifikat) di role institusi.
 *
 * Halaman itu hanya menampilkan peserta yang terhubung ke institusi lewat pengajuan
 * (email peserta ada di pengajuan_details milik pengajuan institusi tersebut). Seeder ini membuat:
 *   - satu pengajuan "disetujui" untuk institusi@simagang.com berisi peserta contoh,
 *   - sertifikat + nilai komponen untuk tiap peserta,
 *   - nilai & grade laporan akhir bila masih kosong.
 *
 * Aman dijalankan berulang (tidak membuat data ganda).
 * Jalankan: php artisan db:seed --class=InstitusiSertifikatSeeder
 */
class InstitusiSertifikatSeeder extends Seeder
{
    public function run(): void
    {
        $institusi = User::where('email', 'institusi@simagang.com')->first()?->institusi;
        if (! $institusi) {
            $this->command?->warn('Akun institusi@simagang.com belum ada; jalankan DatabaseSeeder dulu.');

            return;
        }

        $interns = Intern::with('user')
            ->whereHas('user', fn ($q) => $q->whereIn('email', [
                'ahmad.fauzi@example.com',
                'siti.nurhaliza@example.com',
                'budi.santoso@example.com',
            ]))
            ->get();

        if ($interns->isEmpty()) {
            $this->command?->warn('Peserta contoh belum ada; jalankan DatabaseSeeder dulu.');

            return;
        }

        // 1) Pengajuan institusi yang memuat peserta contoh
        $noSurat = 'SEED/UNHAS/SERT/2026';
        $pengajuanId = DB::table('pengajuans')->where('no_surat', $noSurat)->value('id');
        if (! $pengajuanId) {
            $pengajuanId = DB::table('pengajuans')->insertGetId([
                'institusi_id' => $institusi->id,
                'surat_path' => 'pengajuan/contoh-surat.pdf',
                'status' => 'approved',
                'no_surat' => $noSurat,
                'tujuan_surat' => 'Kementerian Komunikasi dan Digital',
                'start_date' => now()->subMonths(3)->toDateString(),
                'end_date' => now()->addMonth()->toDateString(),
                'keperluan' => 'Data contoh untuk pengujian menu Nilai institusi',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($interns as $intern) {
            DB::table('pengajuan_details')->updateOrInsert(
                ['pengajuan_id' => $pengajuanId, 'email' => $intern->user->email],
                [
                    'nama' => $intern->name,
                    'jurusan' => $intern->major,
                    'no_telp' => $intern->phone,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // 2) Sertifikat + nilai komponen (rata-rata berbeda supaya grade A/B/C terlihat)
        $profiles = [
            [92, 90, 88, 94, 91, 89, 12],
            [84, 80, 82, 78, 85, 79, 8],
            [70, 66, 72, 68, 71, 65, 5],
        ];

        foreach ($interns->values() as $i => $intern) {
            $certificate = Certificate::updateOrCreate(
                ['intern_id' => $intern->id],
                [
                    'certificate_number' => sprintf('SERT/KOMDIGI/%03d/2026', $intern->id),
                    'issue_date' => now()->subDays(7 * ($i + 1))->toDateString(),
                ]
            );

            [$disiplin, $tanggungJawab, $kerjaSama, $teknis, $etika, $inisiatif, $mikro] = $profiles[$i % count($profiles)];
            CertificateScore::updateOrCreate(
                ['certificate_id' => $certificate->id],
                [
                    'discipline_attendance' => $disiplin,
                    'responsibility' => $tanggungJawab,
                    'teamwork_communication' => $kerjaSama,
                    'technical_skill' => $teknis,
                    'work_ethic' => $etika,
                    'initiative_creativity' => $inisiatif,
                    'micro_skill' => $mikro,
                ]
            );

            // 3) Nilai laporan akhir (hanya diisi bila masih kosong)
            $report = FinalReport::where('intern_id', $intern->id)->first();
            if ($report && $report->score === null) {
                $score = [90, 78, 66][$i % 3];
                $report->update(['score' => $score, 'grade' => $score >= 85 ? 'A' : ($score >= 70 ? 'B' : 'C')]);
            }
        }

        $this->command?->info('Sertifikat contoh untuk ' . $institusi->nama_institusi . ': ' . $interns->count() . ' peserta.');
    }
}
