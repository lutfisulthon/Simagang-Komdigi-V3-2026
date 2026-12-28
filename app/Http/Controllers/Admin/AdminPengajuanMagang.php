<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Pengajuan;
use App\Models\PengajuanDetail;
use Illuminate\Support\Facades\Auth;
use App\Services\MagangNotifier;
use App\Services\PengajuanWhatsappService;
use App\Services\SuratBalasanPdfService;
use Illuminate\Support\Facades\DB;
use App\Models\Lowongan;

class AdminPengajuanMagang extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:manage_pengajuan');
    }

    public function index()
    {   
        // KALAU MAU DITAMBAHKAN JUGA UNTUK FULL AKSES:
        // $industri = Industri::where('nama_industri', 'BBLSDM Komdigi Makassar')->firstOrFail();
        $industri = auth()->user()->industri;

        $baseQuery = Pengajuan::with([
            'institusi',
            'lowongan'
        ]);

        if ($industri) {
            $baseQuery->whereHas('lowongan.industri', function ($query) {
                $query->whereKey(\App\Models\Tenant::industriPusat()?->id ?? 0);
            });
        }

        // Filter pencarian
        if (request('search')) {
            $search = request('search');

            $baseQuery->where(function ($query) use ($search) {
                $query->where('no_surat', 'like', "%{$search}%")
                    ->orWhereHas('institusi', function ($q) use ($search) {
                        $q->where('nama_institusi', 'like', "%{$search}%");
                    });
            });
        }

        // Filter status
        if (request('status')) {
            $baseQuery->where('status', request('status'));
        }

        $pengajuanTabel = $baseQuery
            ->latest()
            ->get();

        // Hitung jumlah peserta per pengajuan
        $jumlahPeserta = PengajuanDetail::selectRaw('pengajuan_id, COUNT(*) as total_peserta')
            ->groupBy('pengajuan_id')
            ->pluck('total_peserta', 'pengajuan_id');

        foreach ($pengajuanTabel as $pengajuan) {
            $pengajuan->jumlah_peserta = $jumlahPeserta[$pengajuan->id] ?? 0;
        }

        // Statistik
        $totalPengajuan = $pengajuanTabel->count();
        $totalDiterima = $pengajuanTabel->where('status', 'approved')->count();
        $totalDitolak = $pengajuanTabel->where('status', 'rejected')->count();
        $totalMenunggu = $pengajuanTabel->where('status', 'pending')->count();
        $totalRevisi = $pengajuanTabel->where('status', 'revised')->count();

        return view('admin.pengajuan.index', compact(
            'pengajuanTabel',
            'jumlahPeserta',
            'totalPengajuan',
            'totalDiterima',
            'totalDitolak',
            'totalMenunggu',
            'totalRevisi'
        ));
    }

    public function show(int $id, PengajuanWhatsappService $whatsappService)
    {
        $pengajuan = Pengajuan::with(['details', 'institusi', 'lowongan', 'lowongan.industri'])
            ->findOrFail($id);

        $whatsapp = $whatsappService->payloadFor($pengajuan);

        return view('admin.pengajuan.show', compact('pengajuan', 'whatsapp'));
    }

    public function destroy(int $id)
    {
        $pengajuan = Pengajuan::findOrFail($id);

        // 🔥 Cek status dulu
        if ($pengajuan->status !== 'rejected') {
            return redirect()
                ->back()
                ->with('error', 'Pengajuan hanya bisa dihapus jika statusnya rejected.');
        }

        // Hapus relasi detail dulu
        $pengajuan->details()->delete();

        // Hapus pengajuan
        $pengajuan->delete();

        return redirect()
            ->route('admin.pengajuan.index')
            ->with('success', 'Pengajuan berhasil dihapus.');
    }


    public function updateStatus(
        Request $request,
        Pengajuan $pengajuan,
        PengajuanWhatsappService $whatsappService
    ) {
        // Status final tidak boleh diubah lagi
        if (in_array($pengajuan->status, ['approved', 'rejected'], true)) {

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Status sudah final dan tidak dapat diubah.',
                ], 422);
            }

            return redirect()
                ->back()
                ->with('error', 'Status sudah final dan tidak dapat diubah.');
        }

        $statusFromRequest = $request->input('status');

        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected,pending,revised'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'nomor_surat_balasan' => [
                $statusFromRequest === 'approved' ? 'required' : 'nullable',
                'string',
                'max:100',
            ],
            'notify_whatsapp' => ['nullable', 'boolean'],
        ]);

        try {

            DB::transaction(function () use ($pengajuan, $validated) {

                // Jika approve dan berasal dari lowongan
                if (
                    $validated['status'] === 'approved' &&
                    !empty($pengajuan->lowongan_id)
                ) {

                    $lowongan = Lowongan::lockForUpdate()
                        ->find($pengajuan->lowongan_id);

                    if ($lowongan) {

                        $jumlahPeserta = $pengajuan->details()->count();

                        // Cek kuota
                        if ($jumlahPeserta > $lowongan->kuota_peserta) {
                            throw new \Exception(
                                "Kuota tidak mencukupi. Sisa kuota hanya {$lowongan->kuota_peserta} peserta."
                            );
                        }

                        // Kurangi kuota
                        $lowongan->decrement(
                            'kuota_peserta',
                            $jumlahPeserta
                        );

                        // Refresh data lowongan setelah decrement
                        $lowongan->refresh();

                        // Jika kuota habis, tutup lowongan
                        if ($lowongan->kuota_peserta <= 0) {
                            $lowongan->update([
                                'status' => 'ditutup',
                            ]);
                        }

                    }
                }

                $pengajuan->update([
                    'status' => $validated['status'],
                    'admin_note' => $validated['status'] === 'revised'
                        ? ($validated['admin_note'] ?? null)
                        : null,
                    'nomor_surat_balasan' => $validated['nomor_surat_balasan'] ?? null,
                ]);
            });

        } catch (\Throwable $e) {

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }

        $message = match ($validated['status']) {
            'approved' => 'Pengajuan berhasil disetujui.',
            'rejected' => 'Pengajuan berhasil ditolak.',
            'revised' => 'Pengajuan ditandai perlu revisi.',
            'pending' => 'Status pengajuan dikembalikan ke pending.',
            default => 'Status berhasil diperbarui.',
        };

        $pengajuan->refresh();
        app(MagangNotifier::class)->diputuskan($pengajuan);

        $whatsapp = $whatsappService->payloadFor(
            $pengajuan->load('institusi')
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'status' => $pengajuan->status,
                'whatsapp' => $whatsapp,
            ]);
        }

        if (
            $request->boolean('notify_whatsapp') &&
            !empty($whatsapp['url'])
        ) {
            return redirect()->away($whatsapp['url']);
        }

        return redirect()
            ->route('admin.pengajuan.show', $pengajuan->id)
            ->with('success', $message);
    }

    public function generateSuratBalasan(Pengajuan $pengajuan, SuratBalasanPdfService $surat)
    {
        return $surat->response($pengajuan);
    }
}
