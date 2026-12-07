<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesIntern;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Certificate;
use App\Models\FinalReport;
use App\Models\Intern;
use App\Models\Logbook;
use App\Models\MicroSkill;
use App\Models\SharingSession;
use App\Services\TimeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Ringkasan beranda peserta magang (API mobile), setara Intern\DashboardController di web. */
class DashboardController extends Controller
{
    use ResolvesIntern;

    public function index(Request $request)
    {
        $user = $request->user();
        $intern = $this->currentIntern($request);
        $today = TimeService::nowWita()->toDateString();

        $todayAttendance = Attendance::where('intern_id', $intern->id)->whereDate('date', $today)->first();

        $counts = Attendance::where('intern_id', $intern->id)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $report = FinalReport::where('intern_id', $intern->id)->latest('id')->first();

        $certificate = Certificate::where('intern_id', $intern->id)->latest()->first();
        $certificateReleased = $certificate && !$certificate->issue_date->copy()->startOfDay()->isFuture();

        $latestApprovedLogbook = Logbook::where('intern_id', $intern->id)
            ->where('approval_status', 'approved')
            ->orderByDesc('approved_at')
            ->first();

        $topMicroSkills = Intern::join('users', 'interns.user_id', '=', 'users.id')
            ->leftJoin('micro_skill_submissions', 'interns.id', '=', 'micro_skill_submissions.intern_id')
            ->select('interns.id as intern_id', 'users.name', 'interns.institution', 'interns.photo_path', DB::raw('COUNT(micro_skill_submissions.id) as total'))
            ->groupBy('interns.id', 'users.name', 'interns.institution', 'interns.photo_path')
            ->where('interns.is_active', true)
            ->orderByDesc('total')
            ->orderBy('users.name')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'intern_id' => $row->intern_id,
                'name' => $row->name,
                'institution' => $row->institution,
                'photo_path' => $row->photo_path,
                'total' => (int) $row->total,
                'is_me' => (int) $row->intern_id === (int) $intern->id,
            ]);

        $todaySharingSessions = SharingSession::with(['speakerUser', 'moderatorUser'])
            ->whereDate('session_date', $today)
            ->orderBy('start_time')
            ->get()
            ->map(fn ($s) => $this->presentSession($s));

        // Pengingat narasumber: sesi mendatang yang judul/deskripsi materinya belum diisi.
        $materialAlert = SharingSession::where('speaker_user_id', $user->id)
            ->whereDate('session_date', '>=', $today)
            ->where(fn ($q) => $q->whereNull('title')->orWhere('title', '')->orWhereNull('description')->orWhere('description', ''))
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->first();

        // Pengingat moderator: sesi yang sudah berlangsung tetapi belum ada foto dokumentasi.
        $documentationAlert = SharingSession::with(['speakerUser', 'moderatorUser'])
            ->where('moderator_user_id', $user->id)
            ->whereDate('session_date', '<=', $today)
            ->where(fn ($q) => $q->whereNull('documentation_photo')->orWhere('documentation_photo', ''))
            ->orderByDesc('session_date')
            ->orderByDesc('start_time')
            ->first();

        return response()->json([
            'success' => true,
            'data' => [
                'intern' => [
                    'id' => $intern->id,
                    'name' => $intern->name,
                    'institution' => $intern->institution,
                    'major' => $intern->major,
                    'photo_path' => $intern->photo_path,
                    'is_active' => (bool) $intern->is_active,
                    'start_date' => $intern->start_date,
                    'end_date' => $intern->end_date,
                ],
                'today_attendance' => $todayAttendance ? [
                    'id' => $todayAttendance->id,
                    'status' => $todayAttendance->status,
                    'check_in' => $todayAttendance->check_in,
                    'check_out' => $todayAttendance->check_out,
                    'check_in_photo_url' => $this->photoUrl($todayAttendance->photo_path),
                    'check_out_photo_url' => $this->photoUrl($todayAttendance->photo_checkout),
                ] : null,
                'attendance_summary' => [
                    'hadir' => (int) ($counts['hadir'] ?? 0),
                    'izin' => (int) ($counts['izin'] ?? 0),
                    'sakit' => (int) ($counts['sakit'] ?? 0),
                    'alfa' => (int) ($counts['alfa'] ?? 0),
                ],
                'micro_skill' => [
                    'total' => MicroSkill::count(),
                    'approved' => $intern->microSkills()->where('status', 'approved')->count(),
                ],
                'final_report' => [
                    'submitted' => $report !== null,
                    'status' => $report?->status,
                    'grade' => $report?->grade,
                    'needs_revision' => (bool) ($report?->needs_revision),
                ],
                'certificate' => $certificate ? [
                    'id' => $certificate->id,
                    'certificate_number' => $certificate->certificate_number,
                    'issue_date' => $certificate->issue_date?->toDateString(),
                    'is_released' => $certificateReleased,
                    'download_url' => $certificateReleased ? url('api/certificate/' . $certificate->id . '/download') : null,
                ] : null,
                'latest_approved_logbook' => $latestApprovedLogbook ? [
                    'id' => $latestApprovedLogbook->id,
                    'date' => $latestApprovedLogbook->date,
                    'activity' => $latestApprovedLogbook->activity,
                    'approved_at' => $latestApprovedLogbook->approved_at,
                ] : null,
                'top_micro_skills' => $topMicroSkills,
                'today_sharing_sessions' => $todaySharingSessions,
                'alerts' => [
                    'must_fill_sharing_material' => $materialAlert !== null,
                    'sharing_material_session' => $materialAlert ? $this->presentSession($materialAlert) : null,
                    'must_upload_sharing_documentation' => $documentationAlert !== null,
                    'sharing_documentation_session' => $documentationAlert ? $this->presentSession($documentationAlert) : null,
                ],
            ],
        ]);
    }

    private function photoUrl(?string $path): ?string
    {
        return $path ? url('api/attendance/photo/' . basename($path)) : null;
    }

    private function presentSession(SharingSession $s): array
    {
        return [
            'id' => $s->id,
            'title' => $s->title,
            'description' => $s->description,
            'session_date' => $s->session_date,
            'start_time' => $s->start_time,
            'end_time' => $s->end_time ?? null,
            'speaker_name' => $s->speakerUser?->name,
            'moderator_name' => $s->moderatorUser?->name,
        ];
    }
}
