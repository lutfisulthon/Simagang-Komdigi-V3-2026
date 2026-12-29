<?php

namespace App\Http\Controllers\Institusi;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Intern;
use App\Models\Tenant;
use App\Services\HolidayService;
use App\Services\TimeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
    private function getInstitusiInternIds(): \Illuminate\Support\Collection
    {
        $institusi = Auth::user()->institusi;

        if (!$institusi) {
            return collect();
        }

        return DB::table('interns')
            ->tap([\App\Models\Intern::class, 'gabungPengajuan'])
            ->join('pengajuans', 'pengajuans.id', '=', 'pengajuan_details.pengajuan_id')
            ->where('pengajuans.institusi_id', $institusi->id)
            ->pluck('interns.id');
    }

    public function index(Request $request)
    {
        $institusi = Auth::user()->institusi;
        $internIds = $this->getInstitusiInternIds();

        // Peserta kampus bisa tersebar di beberapa kantor: "hari ini" mengikuti zona waktu kantor masing-masing.
        $kantorPeserta = Intern::whereIn('id', $internIds)->pluck('tenant_id', 'id')->map(fn ($id) => (int) $id);
        $zonaKantor = Tenant::whereIn('id', $kantorPeserta->unique())->pluck('zona_waktu', 'id');
        $sekarang = $kantorPeserta->unique()
            ->mapWithKeys(fn ($id) => [$id => TimeService::nowIn($zonaKantor[$id] ?? TimeService::ZONA_BAWAAN)]);
        $hariIni = fn ($tenantId) => $sekarang[(int) $tenantId]->toDateString();
        $absensiHariIni = fn ($q) => $q->whereIn('intern_id', $internIds)->where(function ($w) use ($kantorPeserta, $hariIni) {
            foreach ($kantorPeserta->keys()->groupBy(fn ($id) => $hariIni($kantorPeserta[$id])) as $tanggal => $ids) {
                $w->orWhere(fn ($x) => $x->whereIn('intern_id', $ids)->whereDate('date', $tanggal));
            }
        });

        // query absensi
        $query = Attendance::query()
            ->with('intern')
            ->whereIn('intern_id', $internIds);

        // FILTER PESERTA
        if ($request->filled('intern_id')) {
            $query->where('intern_id', $request->integer('intern_id'));
        }

        // DEFAULT = HARI INI
        if (!$request->filled('date_from') && !$request->filled('date_to')) {
            $absensiHariIni($query);
        } else {

            if ($request->filled('date_from')) {
                $query->whereDate('date', '>=', $request->date('date_from'));
            }

            if ($request->filled('date_to')) {
                $query->whereDate('date', '<=', $request->date('date_to'));
            }
        }

        // FILTER STATUS
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $attendances = $query
            ->latest('date')
            ->paginate(20)
            ->withQueryString();

        
        // data intern
        $interns = Intern::whereIn('interns.id', $internIds)
            ->join('users', 'interns.user_id', '=', 'users.id')->select('interns.*')->orderBy('users.name')
            ->get();

        // persentase kehadiran
        $internStatistics = $interns->map(function ($intern) {

            $totalAttendance = Attendance::where('intern_id', $intern->id)->count();

            $totalPresent = Attendance::where('intern_id', $intern->id)
                ->where('status', 'hadir')
                ->count();

            $percentage = $totalAttendance > 0
                ? round(($totalPresent / $totalAttendance) * 100)
                : 0;

            $intern->attendance_percentage = $percentage;

            return $intern;
        })->sortBy([['is_active', 'desc'], ['attendance_percentage', 'asc']]);

        // absen hari ini
        $todayAbsentInterns = collect();

        // Peserta kampus bisa tersebar di beberapa kantor; hari liburnya mengikuti kantor masing-masing.
        $libur = $interns->where('is_active', true)->pluck('tenant_id')->unique()
            ->mapWithKeys(fn ($id) => [(int) $id => HolidayService::getHolidayName($sekarang[(int) $id], $id)])
            ->filter();
        $namaKantor = Tenant::whereIn('id', $libur->keys())->pluck('nama_tenant', 'id');
        $kantorLibur = $libur->mapWithKeys(fn ($nama, $id) => [$namaKantor[$id] ?? 'Tanpa kantor' => $nama])->all();

        $showAbsentToday =
            !$request->filled('date_from')
            && !$request->filled('date_to');

        if ($showAbsentToday) {

            $presentIds = $absensiHariIni(Attendance::query())->pluck('intern_id');

            // Hanya peserta yang masih menjalani magang: aktif dan periode magangnya
            // sedang berjalan. Alumni (dilepas atau lewat end_date) tidak perlu absen.
            $todayAbsentInterns = $interns
                ->filter(fn ($intern) => $intern->is_active
                    && !$libur->has((int) $intern->tenant_id)
                    && (!$intern->end_date || $intern->end_date->toDateString() >= $hariIni($intern->tenant_id))
                    && (!$intern->start_date || $intern->start_date->toDateString() <= $hariIni($intern->tenant_id)))
                ->whereNotIn('id', $presentIds->toArray());

            if ($request->filled('intern_id')) {
                $todayAbsentInterns = $todayAbsentInterns
                    ->where('id', $request->integer('intern_id'));
            }

            $todayAbsentInterns = Attendance::saringBelumAbsen($todayAbsentInterns, $request->input('status'));
        }

        return view('institusi.attendance.index', compact(
            'institusi',
            'attendances',
            'interns',
            'todayAbsentInterns',
            'hariIni',
            'kantorLibur',
            'internStatistics'
        ));
    }

    public function show(Request $request, Intern $intern)
    {
        $internIds = $this->getInstitusiInternIds();

        // Pastikan intern milik institusi ini
        abort_unless($internIds->contains($intern->id), 403);

        $query = Attendance::where('intern_id', $intern->id);

        // FILTER TANGGAL
        if ($request->filled('date_from')) {
            $query->whereDate('date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('date', '<=', $request->input('date_to'));
        }

        // FILTER STATUS
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $attendances = $query
            ->latest('date')
            ->paginate(20)
            ->withQueryString();

        // Statistik
        $totalAttendance = Attendance::where('intern_id', $intern->id)->count();

        $totalPresent = Attendance::where('intern_id', $intern->id)
            ->where('status', 'hadir')
            ->count();

        $attendancePercentage = $totalAttendance > 0
            ? round(($totalPresent / $totalAttendance) * 100)
            : 0;

        return view('institusi.attendance.show', compact(
            'intern',
            'attendances',
            'attendancePercentage',
            'totalAttendance',
            'totalPresent'
        ));
    }

    public function servePhoto(string $filename)
    {
        if ($filename !== basename($filename)) {
            abort(404, 'File not found');
        }

        $internIds = $this->getInstitusiInternIds();
        $photoPath = 'private/attendance-photos/' . $filename;

        Attendance::whereIn('intern_id', $internIds)
            ->where(function ($query) use ($photoPath) {
                $query->where('photo_path', $photoPath)
                    ->orWhere('photo_checkout', $photoPath);
            })
            ->firstOrFail();

        $fullPath = storage_path('app/' . $photoPath);

        if (!file_exists($fullPath)) {
            abort(404, 'File not found');
        }

        $headers = [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0, private',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ];

        return response()->file($fullPath, $headers);
    }

}