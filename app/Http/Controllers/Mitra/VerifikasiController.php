<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Services\MitraVerifikasiService;
use Illuminate\Http\Request;

/** Halaman Status Verifikasi untuk akun mitra (industri dan kampus/sekolah). */
class VerifikasiController extends Controller
{
    public function __construct(private MitraVerifikasiService $verifikasi)
    {
    }

    public function show(Request $request)
    {
        return view('mitra.verifikasi.show', ['approval' => $this->verifikasi->untukUser($request->user())]);
    }

    public function submit(Request $request)
    {
        $request->validate(
            ['pernyataan' => ['accepted']],
            ['pernyataan.accepted' => 'Centang pernyataan kebenaran data terlebih dahulu.']
        );

        $mitra = MitraVerifikasiService::mitraMilik($request->user());

        if (! $mitra || $mitra->profileCompletion()['percent'] < 100) {
            return back()->with('error', 'Lengkapi profil sampai 100% sebelum mengajukan verifikasi.');
        }

        if (! $this->verifikasi->ajukan($mitra, $request->user())) {
            return back()->with('error', 'Pengajuan Anda sedang diproses atau sudah disetujui.');
        }

        return redirect()->route('mitra.verifikasi.show')
            ->with('success', 'Pengajuan verifikasi terkirim. Admin akan meninjau data Anda.');
    }
}
