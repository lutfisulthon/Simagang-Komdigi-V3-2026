<?php

namespace App\Http\Controllers\Industri;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\FinalReport;
use App\Models\Industri;
use App\Models\Intern;
use App\Models\Pengajuan;
use App\Services\TimeService;
use Illuminate\Support\Facades\DB;

class IndustriDashboardController extends Controller
{
    public function index()
    {
        $industri = Industri::where('user_id', auth()->id())->first();

        $data = [
            'industri' => $industri,
            'completion' => ['percent' => 0, 'missing' => array_values(Industri::PROFILE_FIELDS)],
            'lowonganTotal' => 0,
            'lowonganDibuka' => 0,
            'lowonganPending' => 0,
            'lowongans' => collect(),
            'pengajuanCounts' => collect(),
            'pengajuanTerbaru' => collect(),
            'interns' => collect(),
            'attendancesToday' => collect(),
            'hadirHariIni' => 0,
            'laporanPending' => 0,
        ];

        if (! $industri) {
            return view('industri.dashboard', $data);
        }

        $data['completion'] = $industri->profileCompletion();

        // ── Lowongan ──
        $data['lowonganTotal'] = $industri->lowongans()->count();
        $data['lowonganDibuka'] = $industri->lowongans()
            ->where('status', 'dibuka')->where('status_verifikasi', 'disetujui')->count();
        $data['lowonganPending'] = $industri->lowongans()->where('status_verifikasi', 'pending')->count();
        $data['lowongans'] = $industri->lowongans()
            ->withCount('pengajuans')
            ->latest()
            ->take(5)
            ->get();

        // ── Pengajuan ke lowongan milik industri ──
        $pengajuanQuery = Pengajuan::whereHas('lowongan', fn ($q) => $q->where('industri_id', $industri->id));
        $data['pengajuanCounts'] = (clone $pengajuanQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $data['pengajuanTerbaru'] = (clone $pengajuanQuery)
            ->with(['institusi', 'lowongan'])
            ->withCount('details')
            ->latest()
            ->take(5)
            ->get();

        // ── Peserta aktif (cara yang sama dengan menu Absensi/Logbook/Laporan: email di detail pengajuan) ──
        $internIds = DB::table('interns')
            ->join('users', 'users.id', '=', 'interns.user_id')
            ->join('pengajuan_details', 'pengajuan_details.email', '=', 'users.email')
            ->join('pengajuans', 'pengajuans.id', '=', 'pengajuan_details.pengajuan_id')
            ->join('lowongans', 'lowongans.id', '=', 'pengajuans.lowongan_id')
            ->where('lowongans.industri_id', $industri->id)
            ->where('interns.is_active', true)
            ->distinct()
            ->pluck('interns.id');

        if ($internIds->isNotEmpty()) {
            $today = TimeService::nowWita()->toDateString();

            $data['interns'] = Intern::with('user')->whereIn('id', $internIds)->get()
                ->sortBy(fn ($i) => $i->user->name ?? $i->name)->values();
            $data['attendancesToday'] = Attendance::whereIn('intern_id', $internIds)
                ->whereDate('date', $today)
                ->get()
                ->keyBy('intern_id');
            $data['hadirHariIni'] = $data['attendancesToday']->where('status', 'hadir')->count();
            $data['laporanPending'] = FinalReport::whereIn('intern_id', $internIds)->where('status', 'pending')->count();
        }

        return view('industri.dashboard', $data);
    }
}
