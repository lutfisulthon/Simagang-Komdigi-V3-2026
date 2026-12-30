<?php

namespace App\Http\Controllers;

use App\Models\Persetujuan;
use App\Models\User;
use Illuminate\Http\Request;

/** Halaman persetujuan penggunaan data dan NDA; menu lain dikunci oleh middleware Authenticate. */
class PersetujuanController extends Controller
{
    public function show(Request $request)
    {
        $dokumen = Persetujuan::kurang($request->user());

        return $dokumen ? view('auth.persetujuan', compact('dokumen')) : redirect($this->dashboard($request->user()));
    }

    public function store(Request $request)
    {
        $dokumen = Persetujuan::kurang($request->user());

        $request->validate(
            array_map(fn () => ['accepted'], $dokumen),
            ['accepted' => 'Centang pernyataan ini untuk melanjutkan.'],
        );

        Persetujuan::catat($request->user(), $dokumen);

        return redirect($this->dashboard($request->user()))->with('success', 'Terima kasih, persetujuan Anda sudah tersimpan.');
    }

    private function dashboard(User $user): string
    {
        return route(match (true) {
            $user->isAdmin() => 'admin.dashboard',
            $user->isMentor() => 'mentor.dashboard',
            $user->isInstitusi() => 'institusi.dashboard',
            $user->isIndustri() => 'industri.dashboard',
            default => 'intern.dashboard',
        });
    }
}
