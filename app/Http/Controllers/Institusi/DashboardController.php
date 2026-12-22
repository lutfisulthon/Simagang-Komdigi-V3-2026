<?php

namespace App\Http\Controllers\Institusi;

use App\Http\Controllers\Controller;
use App\Models\Institusi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $institusi = $user->institusi;

        // Akun institusi tanpa data institusi: keluar dan kembali ke halaman masuk
        if (!$institusi) {
            Auth::logout();
            return redirect()->route('login')->with('error', 'Data profil institusi Anda tidak lengkap. Hubungi admin Simagang.');
        }

        $lowongan = DB::table('lowongans')
            ->join('pengajuans', 'lowongans.id', '=', 'pengajuans.lowongan_id')
            ->where('pengajuans.institusi_id', $institusi->id)
            ->select('lowongans.*')
            ->first();

        $totalPengajuan = $institusi->pengajuans()->count();
        $pengajuanPending = $institusi->pengajuans()->where('status', 'pending')->count();
        $pengajuanApproved = $institusi->pengajuans()->where('status', 'approved')->count();
        $pengajuanRejected = $institusi->pengajuans()->where('status', 'rejected')->count();


        return view('institusi.dashboard', compact(
            'institusi',
            'totalPengajuan',
            'pengajuanPending',
            'pengajuanApproved',
            'pengajuanRejected',
        ));
    }
}
    