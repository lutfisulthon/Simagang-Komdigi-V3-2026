<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\KantorDilihat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Super admin memilih kantor yang datanya ditampilkan di halaman operasional admin. */
class AdminKantorDilihatController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kantor' => ['required', Rule::in([KantorDilihat::SEMUA, ...KantorDilihat::daftar()->keys()->all()])],
        ], ['kantor.*' => 'Kantor tidak ditemukan.']);

        $request->session()->put(KantorDilihat::SESI, $data['kantor']);

        return redirect()->to(KantorDilihat::halamanDaftar(parse_url(url()->previous(), PHP_URL_PATH) ?: ''));
    }
}
