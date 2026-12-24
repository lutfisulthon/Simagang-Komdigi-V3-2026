<?php

namespace App\Http\Controllers\Industri;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\CertificatePdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Template dan tanda tangan sertifikat milik kantor yang login. */
class IndustriSertifikatController extends Controller
{
    public function __construct(private CertificatePdfService $pdf)
    {
    }

    public function edit()
    {
        return view('industri.sertifikat.edit', ['tenant' => $this->kantor()]);
    }

    public function update(Request $request)
    {
        $tenant = $this->kantor();

        $request->validate([
            'template' => [$tenant->sertifikat_template ? 'nullable' : 'required', 'file', 'mimes:pdf', 'max:5120'],
            'ttd' => [$tenant->sertifikat_ttd ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'template.required' => 'Unggah template sertifikat (PDF).',
            'template.mimes' => 'Template harus berupa PDF.',
            'template.max' => 'Ukuran template maksimal 5 MB.',
            'ttd.required' => 'Unggah gambar tanda tangan.',
            'ttd.image' => 'Tanda tangan harus berupa gambar.',
            'ttd.mimes' => 'Tanda tangan harus JPG atau PNG.',
            'ttd.max' => 'Ukuran tanda tangan maksimal 2 MB.',
        ]);

        if ($request->hasFile('template') && ! $this->pdf->templateTerbaca($request->file('template')->getRealPath())) {
            throw ValidationException::withMessages([
                'template' => 'PDF ini tidak bisa dibaca. Simpan ulang sebagai PDF versi 1.4 tanpa kata sandi, lalu coba lagi.',
            ]);
        }

        $lama = [];
        foreach (['template' => 'sertifikat_template', 'ttd' => 'sertifikat_ttd'] as $input => $kolom) {
            if ($request->hasFile($input)) {
                $lama[] = $tenant->{$kolom};
                $tenant->{$kolom} = $request->file($input)->store('private/sertifikat/' . $tenant->id, 'local');
            }
        }
        $tenant->save();
        Storage::disk('local')->delete(array_filter($lama));

        return redirect()->route('industri.sertifikat.edit')->with('success', 'Template sertifikat kantor disimpan.');
    }

    /** PDF contoh dengan data palsu, memakai berkas kantor ini. */
    public function pratinjau()
    {
        return $this->kirim($this->pdf->contoh($this->kantor()));
    }

    /** Halaman kosong berisi posisi teks, untuk pegangan saat mendesain template. */
    public function panduan()
    {
        return $this->kirim($this->pdf->contoh(null));
    }

    private function kirim(string $pdf)
    {
        return response($pdf)->header('Content-Type', 'application/pdf');
    }

    private function kantor(): Tenant
    {
        return Tenant::current() ?? abort(404);
    }
}
