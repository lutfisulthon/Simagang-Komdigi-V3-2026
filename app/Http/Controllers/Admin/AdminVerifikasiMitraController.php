<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Industri;
use App\Models\Institusi;
use App\Services\MitraVerifikasiService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/** Antrean dan keputusan verifikasi akun mitra (industri dan kampus/sekolah). */
class AdminVerifikasiMitraController extends Controller
{
    private const PER_HALAMAN = 10;

    public function __construct(private MitraVerifikasiService $verifikasi)
    {
    }

    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['menunggu', 'disetujui', 'ditolak', 'draf', 'semua'], true) ? $request->query('status') : 'menunggu';
        $jenis = in_array($request->query('jenis'), ['industri', 'institusi'], true) ? $request->query('jenis') : null;
        $q = is_string($request->query('q')) ? trim($request->query('q')) : '';

        $semua = $this->verifikasi->antrean($status, $jenis, $q);
        $halaman = LengthAwarePaginator::resolveCurrentPage();

        $rows = new LengthAwarePaginator(
            $semua->forPage($halaman, self::PER_HALAMAN)->map(fn ($m) => $this->verifikasi->data($m))->values(),
            $semua->count(),
            self::PER_HALAMAN,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin.verifikasi-mitra.index', compact('rows', 'status', 'jenis', 'q') + ['counts' => $this->verifikasi->jumlah()]);
    }

    public function show(string $key)
    {
        $row = $this->verifikasi->data($this->mitra($key));

        return view('admin.verifikasi-mitra.show', [
            'row' => $row,
            'reasons' => MitraVerifikasiService::ALASAN_CEPAT[$row['jenis']],
            'checklist' => MitraVerifikasiService::CHECKLIST[$row['jenis']],
            'late' => $row['late'],
        ]);
    }

    public function approve(Request $request, string $key)
    {
        $mitra = $this->mitra($key);

        $poin = MitraVerifikasiService::CHECKLIST[$mitra instanceof Industri ? 'industri' : 'institusi'];

        if (array_diff(array_keys($poin), (array) $request->input('cek', []))) {
            return back()->with('error', 'Centang semua poin pemeriksaan dulu sebelum menyetujui.');
        }

        if (! $this->verifikasi->setujui($mitra, $request->user(), array_values($poin))) {
            return back()->with('error', 'Pengajuan ini sudah diputuskan.');
        }

        return redirect()->route('admin.verifikasi-mitra.show', $key)
            ->with('success', $this->nama($mitra) . ' disetujui. Mitra mendapat notifikasi dan semua menunya terbuka.');
    }

    public function reject(Request $request, string $key)
    {
        $mitra = $this->mitra($key);

        $alasan = $request->validate(
            ['alasan' => ['required', 'string', 'min:10', 'max:500']],
            [
                'alasan.required' => 'Tulis alasan penolakan.',
                'alasan.min' => 'Alasan minimal 10 karakter supaya mitra tahu apa yang harus diperbaiki.',
                'alasan.max' => 'Alasan maksimal 500 karakter.',
            ]
        )['alasan'];

        if (! $this->verifikasi->tolak($mitra, $request->user(), $alasan)) {
            return back()->with('error', 'Pengajuan ini sudah diputuskan.');
        }

        return redirect()->route('admin.verifikasi-mitra.show', $key)
            ->with('success', $this->nama($mitra) . ' ditolak. Mitra mendapat notifikasi beserta alasannya.');
    }

    private function mitra(string $key): Industri|Institusi
    {
        return $this->verifikasi->cari($key) ?? abort(404);
    }

    private function nama(Industri|Institusi $mitra): string
    {
        return $mitra instanceof Industri ? $mitra->nama_industri : $mitra->nama_institusi;
    }
}
