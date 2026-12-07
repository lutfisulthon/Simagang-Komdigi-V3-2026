<?php

namespace App\Http\Controllers\Api\Mentor;

use App\Models\Attendance;
use App\Models\Intern;
use App\Models\Logbook;
use App\Models\MicroSkillSubmission;
use App\Services\HolidayService;
use App\Services\TimeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Ringkasan dashboard mentor, setara Mentor\DashboardController di web. */
class DashboardController extends MentorApiController
{
    public function index(Request $request)
    {
        $mentor = $this->mentor($request);
        $nowWita = TimeService::nowWita();
        $today = $nowWita->toDateString();
        $isHoliday = HolidayService::isHoliday($nowWita);

        $activeInterns = $mentor->interns()->where('is_active', true)->orderBy(\App\Models\User::select('name')->whereColumn('users.id', 'interns.user_id'))->get();
        $activeIds = $activeInterns->pluck('id');
        $allIds = $this->internIds($mentor);
        $alumniCount = $mentor->interns()->where('is_active', false)->count();

        $todayAttendances = Attendance::whereIn('intern_id', $activeIds->all() ?: [0])
            ->whereDate('date', $today)
            ->with('intern')
            ->orderByDesc('created_at')
            ->get();

        $absentInterns = collect();
        if (!$isHoliday) {
            $presentIds = $todayAttendances->pluck('intern_id')->all();
            $absentInterns = $activeInterns->whereNotIn('id', $presentIds)->values();
        }

        $todayLogbookCount = Logbook::whereIn('intern_id', $activeIds->all() ?: [0])
            ->whereDate('date', $today)
            ->count();

        // Logbook yang belum disetujui (semua tanggal) supaya mentor tahu yang perlu ditinjau.
        $pendingQuery = Logbook::whereIn('intern_id', $allIds->all() ?: [0])
            ->where(function ($q) {
                $q->whereNull('approval_status')->orWhere('approval_status', '!=', 'approved');
            });
        $pendingLogbookCount = (clone $pendingQuery)->count();
        $pendingLogbooks = $pendingQuery->with('intern')
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $microToday = MicroSkillSubmission::whereIn('intern_id', $activeIds->all() ?: [0])
            ->whereDate('submitted_at', $today)
            ->count();

        $topMicroSkills = Intern::join('users', 'interns.user_id', '=', 'users.id')
            ->leftJoin('micro_skill_submissions', 'interns.id', '=', 'micro_skill_submissions.intern_id')
            ->whereIn('interns.id', $activeIds->all() ?: [0])
            ->select('interns.id as intern_id', 'users.name', 'interns.institution', 'interns.photo_path', DB::raw('COUNT(micro_skill_submissions.id) as total'))
            ->groupBy('interns.id', 'users.name', 'interns.institution', 'interns.photo_path')
            ->orderByDesc('total')
            ->orderBy('users.name')
            ->limit(5)
            ->get()
            ->map(fn ($row) => [
                'intern_id' => $row->intern_id,
                'name' => $row->name,
                'institution' => $row->institution,
                'photo_path' => $row->photo_path,
                'total' => (int) $row->total,
            ]);

        $presentCount = $todayAttendances->where('status', 'hadir')->count();
        $leaveCount = $todayAttendances->whereIn('status', ['izin', 'sakit'])->count();

        return response()->json([
            'success' => true,
            'data' => [
                'mentor' => [
                    'id' => $mentor->id,
                    'name' => $mentor->name,
                    'position' => $mentor->position,
                    'photo_path' => $mentor->photo_path,
                ],
                'today' => $today,
                'server_time' => $nowWita->toDateTimeString(),
                'is_holiday' => $isHoliday,
                'holiday_name' => HolidayService::getHolidayName($nowWita),
                'stats' => [
                    'active_interns' => $activeInterns->count(),
                    'alumni' => $alumniCount,
                    'present_today' => $presentCount,
                    'leave_today' => $leaveCount,
                    'absent_today' => $absentInterns->count(),
                    'logbook_today' => $todayLogbookCount,
                    'logbook_pending' => $pendingLogbookCount,
                    'micro_skill_today' => $microToday,
                ],
                'today_attendances' => $todayAttendances->map(fn ($a) => [
                    'id' => $a->id,
                    'status' => $a->status,
                    'check_in' => $a->check_in,
                    'check_out' => $a->check_out,
                    'intern' => $this->internBrief($a->intern),
                ])->values(),
                'absent_interns' => $absentInterns->map(fn ($i) => $this->internBrief($i))->values(),
                'pending_logbooks' => $pendingLogbooks->map(fn ($l) => [
                    'id' => $l->id,
                    'date' => optional($l->date)->toDateString(),
                    'activity' => $l->activity,
                    'approval_status' => $l->approval_status,
                    'intern' => $this->internBrief($l->intern),
                ])->values(),
                'top_micro_skills' => $topMicroSkills,
            ],
        ]);
    }
}
