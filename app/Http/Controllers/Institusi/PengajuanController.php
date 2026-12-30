<?php

namespace App\Http\Controllers\Institusi;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Pengajuan;
use App\Models\Lowongan;
use App\Models\PengajuanDetail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Services\MagangNotifier;
use App\Services\PengajuanWhatsappService;
use App\Services\SuratBalasanPdfService;
use Illuminate\Support\Facades\DB;
use App\Support\SafeUpload;



class PengajuanController extends Controller
{
    public function index(Request $request)
    {
        $query = Pengajuan::where(
            'institusi_id',
            Auth::user()->institusi->id
        );

        // filter nomor pengajuan
        if ($request->filled('search')) {
            $query->where('no_surat', 'like', '%' . $request->search . '%');
        }

        // filter status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // filter tanggal
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        // ambil data
        $pengajuans = $query
            ->orderByRaw("status = 'pending' DESC")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        // statistik
        $allPengajuans = Pengajuan::where(
            'institusi_id',
            Auth::user()->institusi->id
        )->get();

        $totalPengajuan = $allPengajuans->count();
        $totalPengajuanFilter = $pengajuans->total();
        $pengajuanPending = $allPengajuans->where('status', 'pending')->count();
        $pengajuanApproved = $allPengajuans->where('status', 'approved')->count();
        $pengajuanRejected = $allPengajuans->where('status', 'rejected')->count();
        $pengajuanRevised = $allPengajuans->where('status', 'revised')->count();

        return view('institusi.pengajuan.index', compact(
            'pengajuans',
            'totalPengajuan',
            'pengajuanPending',
            'pengajuanApproved',
            'pengajuanRejected',
            'pengajuanRevised',
            'totalPengajuanFilter'
        ));
    }
    
    public function create(Lowongan $lowongan)
    {
        // Lowongan yang belum disetujui admin tidak boleh dilamar lewat URL langsung.
        abort_unless($lowongan->status_verifikasi === 'disetujui', 404);

        return view('institusi.pengajuan.create', compact('lowongan'));
    }

    public function store(Request $request)
    {
        // dd([
        //     'hasFile' => $request->hasFile('surat_magang'),
        //     'file' => $request->file('surat_magang'),
        //     'error' => $request->file('surat_magang')?->getError(),
        //     'size' => $request->file('surat_magang')?->getSize(),
        // ]);
        $request->validate([
            'surat_magang' => 'required|file|mimes:pdf',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'keperluan' => 'required|string',
            'tujuan_surat' => 'required|string',
            'lowongan_id' => 'nullable|exists:lowongans,id',

            'no_surat' => [
                'required',
                'string',
                Rule::unique('pengajuans', 'no_surat')
                    ->where('institusi_id', Auth::user()->institusi->id),
            ],

            'name' => 'required|array|min:1',
            'name.*' => 'required|string|max:255',

            'email' => 'required|array',
            'email.*' => 'required|email',

            'jurusan' => 'required|array',
            'jurusan.*' => 'required|string|max:255',

            'jenis_kelamin' => 'required|array',
            'jenis_kelamin.*' => 'required|in:L,P',

            'no_telp' => 'required|array',
            'no_telp.*' => 'required|string|max:30',

            'soft_skill.*' => 'nullable|string',
            'hard_skill.*' => 'nullable|string',

            'izin_data' => 'accepted',
        ], [
            'izin_data.accepted' => 'Centang pernyataan izin data peserta terlebih dahulu.',
            'no_surat.unique' =>
                'Nomor surat ini sudah pernah digunakan oleh institusi Anda. Silakan gunakan nomor surat yang berbeda.',
        ]);

        try {

            DB::beginTransaction();

            // ==================================================
            // VALIDASI KUOTA LOWONGAN
            // ==================================================
            if ($request->filled('lowongan_id')) {

                $lowongan = Lowongan::dariKantorAktif()->find($request->lowongan_id);

                if (!$lowongan) {
                    throw new \Exception('Lowongan tidak ditemukan.');
                }

                if ($lowongan->status_verifikasi !== 'disetujui') {
                    throw new \Exception('Lowongan ini belum disetujui admin.');
                }

                if ($lowongan->status !== 'dibuka') {
                    throw new \Exception('Lowongan sudah ditutup.');
                }

                $jumlahPeserta = count($request->name);

                if ($jumlahPeserta > $lowongan->kuota_peserta) {
                    throw new \Exception(
                        "Jumlah peserta yang diajukan ({$jumlahPeserta} orang) melebihi kuota yang tersedia ({$lowongan->kuota_peserta} orang)."
                    );
                }
            }

            // ==================================================
            // UPLOAD FILE
            // ==================================================
            $file = $request->file('surat_magang');

            $extension = SafeUpload::extension($file, ['pdf'], 'pdf');

            $storedFileName =
                'surat_' . time() . '_' . uniqid() . '.' . $extension;

            $destinationPath = storage_path('app/private/surat_magang');

            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }

            if (!$file->move($destinationPath, $storedFileName)) {
                throw new \Exception('Gagal menyimpan file surat magang.');
            }

            $path = 'surat_magang/' . $storedFileName;

            // ==================================================
            // SIMPAN PENGAJUAN
            // ==================================================
            $pengajuan = Pengajuan::create([
                'institusi_id' => Auth::user()->institusi->id,
                'surat_path' => $path,
                'status' => 'pending',
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'keperluan' => $request->keperluan,
                'no_surat' => $request->no_surat,
                'tujuan_surat' => $request->tujuan_surat,
                'lowongan_id' => $request->lowongan_id,
                'izin_data_at' => now(),
                'izin_data_versi' => config('persetujuan.versi'),
            ]);

            // ==================================================
            // SIMPAN DETAIL PESERTA
            // ==================================================
            foreach ($request->name as $i => $nama) {

                PengajuanDetail::create([
                    'pengajuan_id' => $pengajuan->id,
                    'nama' => $nama,
                    'email' => $request->email[$i],
                    'jurusan' => $request->jurusan[$i],
                    'jenis_kelamin' => $request->jenis_kelamin[$i],
                    'no_telp' => $request->no_telp[$i],
                    'soft_skill' => $request->soft_skill[$i] ?? null,
                    'hard_skill' => $request->hard_skill[$i] ?? null,
                ]);
            }

            DB::commit();

            app(MagangNotifier::class)->diajukan($pengajuan);

            return redirect()
                ->route('institusi.pengajuan.index')
                ->with('success', 'Pengajuan berhasil dikirim.');

        } catch (\Throwable $e) {

            DB::rollBack();

            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function edit(int $id)
    {
        $pengajuan = Pengajuan::with('details')
            ->where('institusi_id', Auth::user()->institusi->id)
            ->findOrFail($id);

        if ($pengajuan->status !== 'revised') {
            return redirect()
                ->route('institusi.pengajuan.index')
                ->with('error', 'Pengajuan hanya bisa diedit ketika status revisi. Pengajuan dengan status pending, approved, atau rejected tidak dapat diubah.');
        }

        return view('institusi.pengajuan.edit', compact('pengajuan'));
    }

    public function update(Request $request, int $id)
    {
        $pengajuan = Pengajuan::where('institusi_id', Auth::user()->institusi->id)->findOrFail($id);

        if ($pengajuan->status !== 'revised') {
            return redirect()
                ->route('institusi.pengajuan.index')
                ->with('error', 'Pengajuan hanya bisa diedit ketika status revisi. Pengajuan dengan status pending, approved, atau rejected tidak dapat diubah.');
        }

        $request->validate([
            'surat_magang' => 'nullable|file|mimes:pdf',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'keperluan' => 'required|string',
            'no_surat' => ['required', 'string', Rule::unique('pengajuans', 'no_surat')->where('institusi_id', Auth::user()->institusi->id)->ignore($pengajuan->id)],
            'tujuan_surat' => 'required|string',

            // validasi array peserta
            'name.*' => 'required|string',
            'email.*' => 'required|email',
            'jurusan.*' => 'required|string',
            'jenis_kelamin.*' => 'required|in:L,P',
            'no_telp.*' => 'required|string',
            'soft_skill.*' => 'nullable|string',
            'hard_skill.*' => 'nullable|string',

            'izin_data' => 'accepted',
        ], [
            'izin_data.accepted' => 'Centang pernyataan izin data peserta terlebih dahulu.',
            'no_surat.unique' => 'Nomor surat ini sudah pernah digunakan oleh institusi Anda. Silakan gunakan nomor surat yang berbeda.',
        ]);

        // Handle file upload jika ada
        if ($request->hasFile('surat_magang')) {
            $file = $request->file('surat_magang');
            $fileName = $file->getClientOriginalName();
            $extension = SafeUpload::extension($file, ['pdf'], 'pdf');
            $storedFileName = 'surat_' . time() . '_' . uniqid() . '.' . $extension;
            $destinationPath = storage_path('app/private/surat_magang');

            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }

            if (!$file->move($destinationPath, $storedFileName)) {
                return back()->withErrors(['surat_magang' => 'Gagal menyimpan file.'])->withInput();
            }

            $path = 'surat_magang/' . $storedFileName;
            $pengajuan->surat_path = $path;
        }

        // Update data pengajuan
        $pengajuan->update([
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'keperluan' => $request->keperluan,
            'no_surat' => $request->no_surat,
            'tujuan_surat' => $request->tujuan_surat,
            'surat_path' => $pengajuan->surat_path,
            'izin_data_at' => now(),
            'izin_data_versi' => config('persetujuan.versi'),
        ]);

        // Hapus detail lama
        $pengajuan->details()->delete();

        // Simpan detail baru
        foreach ($request->name as $i => $nama) {
            PengajuanDetail::create([
                'pengajuan_id' => $pengajuan->id,
                'nama' => $nama,
                'email' => $request->email[$i],
                'jurusan' => $request->jurusan[$i],
                'jenis_kelamin' => $request->jenis_kelamin[$i],
                'no_telp' => $request->no_telp[$i],
                'soft_skill' => $request->soft_skill[$i] ?? null,
                'hard_skill' => $request->hard_skill[$i] ?? null,
            ]);
        }

        return redirect()
            ->route('institusi.pengajuan.index')
            ->with('success', 'Pengajuan berhasil diperbarui');
    }

    public function show(int $id, PengajuanWhatsappService $whatsappService)
    {
        $pengajuan = Pengajuan::with(['details', 'institusi', 'lowongan', 'lowongan.industri'])
            ->where('institusi_id', Auth::user()->institusi->id)
            ->findOrFail($id);

        $whatsapp = $whatsappService->payloadFor($pengajuan);

        return view('institusi.pengajuan.show', compact('pengajuan', 'whatsapp'));
    }

    public function destroy(int $id)
    {
        $pengajuan = Pengajuan::where('institusi_id', Auth::user()->institusi->id)->findOrFail($id);

        // 🔥 Cek status dulu
        if ($pengajuan->status !== 'rejected' && $pengajuan->status !== 'pending') {
            return redirect()
                ->back()
                ->with('error', 'Pengajuan hanya bisa dihapus jika statusnya rejected atau pending.');
        }

        // Hapus relasi detail dulu
        $pengajuan->details()->delete();

        // Hapus pengajuan
        $pengajuan->delete();

        return redirect()
            ->route('institusi.pengajuan.index')
            ->with('success', 'Pengajuan berhasil dihapus.');
    }

    public function generateSuratBalasan(Pengajuan $pengajuan, SuratBalasanPdfService $surat)
    {
        // Hanya institusi pemilik pengajuan yang boleh mencetak surat balasannya.
        abort_unless(
            Auth::user()->institusi?->id !== null && $pengajuan->institusi_id === Auth::user()->institusi->id,
            403,
            'Anda tidak memiliki akses ke pengajuan ini.'
        );

        return $surat->response($pengajuan);
    }
}