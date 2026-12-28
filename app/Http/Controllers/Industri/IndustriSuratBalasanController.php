<?php

namespace App\Http\Controllers\Industri;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\SuratBalasanPdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Penanda tangan surat balasan pengajuan magang milik kantor yang login. Kop diambil dari profil kantor. */
class IndustriSuratBalasanController extends Controller
{
    public function edit()
    {
        return view('industri.surat-balasan.edit', ['tenant' => $this->kantor()]);
    }

    public function update(Request $request)
    {
        $tenant = $this->kantor();

        $data = $request->validate([
            'nama_ttd' => ['required', 'string', 'max:100'],
            'jabatan_ttd' => ['required', 'string', 'max:120'],
            'ttd' => [$tenant->surat_ttd ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
        ], [
            'nama_ttd.required' => 'Isi nama penanda tangan.',
            'jabatan_ttd.required' => 'Isi jabatan penanda tangan.',
            'ttd.required' => 'Unggah gambar tanda tangan.',
            'ttd.image' => 'Tanda tangan harus berupa gambar.',
            'ttd.mimes' => 'Tanda tangan harus JPG atau PNG.',
            'ttd.dimensions' => 'Tanda tangan maksimal 4000 x 4000 piksel.',
            'ttd.max' => 'Ukuran tanda tangan maksimal 2 MB.',
        ]);

        $lama = null;
        $tenant->fill(['surat_nama_ttd' => $data['nama_ttd'], 'surat_jabatan_ttd' => $data['jabatan_ttd']]);
        if ($request->hasFile('ttd')) {
            $lama = $tenant->surat_ttd;
            $tenant->surat_ttd = $request->file('ttd')->store('private/surat-balasan/' . $tenant->id, 'local');
        }
        $tenant->save();
        if ($lama) {
            Storage::disk('local')->delete($lama);
        }

        return redirect()->route('industri.surat-balasan.edit')->with('success', 'Pengaturan surat balasan disimpan.');
    }

    /** Surat contoh dengan data palsu, memakai kop dan tanda tangan kantor ini. */
    public function pratinjau(SuratBalasanPdfService $pdf)
    {
        $tenant = $this->kantor();

        if (! $tenant->suratBalasanSiap()) {
            return redirect()->route('industri.surat-balasan.edit')->with('error', 'Lengkapi penanda tangan surat balasan terlebih dahulu.');
        }

        return response($pdf->contoh($tenant))->header('Content-Type', 'application/pdf');
    }

    private function kantor(): Tenant
    {
        return Tenant::current() ?? abort(404);
    }
}
