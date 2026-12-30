<?php

namespace App\Http\Controllers\Industri;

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

class IndustriPengajuanController extends Controller
{
    /**
     * Redirect ke halaman buat profil jika industri belum melengkapi profil.
     */
    /** Pengajuan harus ditujukan ke lowongan milik industri yang sedang login. */
    private function ensureOwnsPengajuan(Pengajuan $pengajuan): void
    {
        $industriId = auth()->user()->industri?->id;

        abort_unless(
            $industriId !== null && $pengajuan->lowongan?->industri_id === $industriId,
            403,
            'Anda tidak memiliki akses ke pengajuan ini.'
        );
    }

    private function requireIndustriProfile(): \Illuminate\Http\RedirectResponse|null
    {
        if (! auth()->user()->industri) {
            return redirect()->route('industri.profile.create')
                ->with('warning', 'Anda harus melengkapi profil perusahaan terlebih dahulu sebelum dapat mengakses fitur ini.');
        }
        return null;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if ($redirect = $this->requireIndustriProfile()) {
            return $redirect;
        }

        // KALAU MAU DITAMBAHKAN JUGA UNTUK FULL AKSES:
        // $industri = Industri::where('nama_industri', 'BBLSDM Komdigi Makassar')->firstOrFail();
        $industri = auth()->user()->industri;


        $baseQuery = Pengajuan::with([
            'institusi',
            'lowongan'
        ])
        ->whereHas('lowongan', function ($query) use ($industri) {
            $query->where('industri_id', $industri->id);
        });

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

        // Statistik semua halaman, dihitung sebelum filter status supaya kartunya tetap utuh
        $jumlah = (clone $baseQuery)->toBase()->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');

        // Filter status
        if (request('status')) {
            $baseQuery->where('status', request('status'));
        }

        $pengajuanTabel = $baseQuery
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        // Hitung jumlah peserta per pengajuan
        $jumlahPeserta = PengajuanDetail::whereIn('pengajuan_id', $pengajuanTabel->pluck('id'))
            ->selectRaw('pengajuan_id, COUNT(*) as total_peserta')
            ->groupBy('pengajuan_id')
            ->pluck('total_peserta', 'pengajuan_id');

        foreach ($pengajuanTabel as $pengajuan) {
            $pengajuan->jumlah_peserta = $jumlahPeserta[$pengajuan->id] ?? 0;
        }

        $totalPengajuan = $jumlah->sum();
        $totalDiterima = $jumlah['approved'] ?? 0;
        $totalDitolak = $jumlah['rejected'] ?? 0;
        $totalMenunggu = $jumlah['pending'] ?? 0;
        $totalRevisi = $jumlah['revised'] ?? 0;

        return view('industri.pengajuan.index', compact(
            'pengajuanTabel',
            'jumlahPeserta',
            'totalPengajuan',
            'totalDiterima',
            'totalDitolak',
            'totalMenunggu',
            'totalRevisi'
        ));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(int $id, PengajuanWhatsappService $whatsappService)
    {
        // Hanya pengajuan ke lowongan milik industri yang login; selain itu 404 (tidak membocorkan keberadaan).
        $pengajuan = Pengajuan::with(['details', 'institusi', 'lowongan', 'lowongan.industri'])
            ->whereHas('lowongan', fn ($q) => $q->where('industri_id', auth()->user()->industri?->id))
            ->findOrFail($id);

        $whatsapp = $whatsappService->payloadFor($pengajuan);

        return view('industri.pengajuan.show', compact('pengajuan', 'whatsapp'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    public function updateStatus(
        Request $request,
        Pengajuan $pengajuan,
        PengajuanWhatsappService $whatsappService
    ) {
        $this->ensureOwnsPengajuan($pengajuan);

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
            'admin_note' => ['nullable', 'required_if:status,rejected', 'string', 'max:2000'],
            'nomor_surat_balasan' => [
                $statusFromRequest === 'approved' && $pengajuan->tenant?->suratBalasanSiap() ? 'required' : 'nullable',
                'string',
                'max:100',
            ],
            // 'notify_whatsapp' => ['nullable', 'boolean'],
        ], [
            'admin_note.required_if' => 'Isi alasan penolakan.',
            'nomor_surat_balasan.required' => 'Isi nomor surat balasan.',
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
                    'admin_note' => in_array($validated['status'], ['revised', 'rejected'], true)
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
                // 'whatsapp' => $whatsapp,
            ]);
        }

        if (
            $request->boolean('notify_whatsapp') &&
            !empty($whatsapp['url'])
        ) {
            return redirect()->away($whatsapp['url']);
        }

        return redirect()
            ->route('industri.pengajuan.show', $pengajuan->id)
            ->with('success', $message);
    }

    /** Nomor surat untuk pengajuan yang disetujui sebelum surat balasan kantor diatur. */
    public function simpanNomorSurat(Request $request, Pengajuan $pengajuan)
    {
        $this->ensureOwnsPengajuan($pengajuan);
        abort_unless($pengajuan->status === 'approved', 422, 'Pengajuan belum disetujui.');

        $data = $request->validate(['nomor_surat_balasan' => ['required', 'string', 'max:100']], [
            'nomor_surat_balasan.required' => 'Isi nomor surat balasan.',
        ]);

        // updated_at adalah tanggal surat (tanggal disetujui), jadi tidak boleh ikut berubah.
        $pengajuan->timestamps = false;
        $pengajuan->update($data);

        return redirect()->route('industri.pengajuan.show', $pengajuan)->with('success', 'Nomor surat balasan disimpan.');
    }

    public function generateSuratBalasan(Pengajuan $pengajuan, SuratBalasanPdfService $surat)
    {
        $this->ensureOwnsPengajuan($pengajuan);

        return $surat->response($pengajuan);
    }
}
