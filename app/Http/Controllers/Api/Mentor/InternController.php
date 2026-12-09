<?php

namespace App\Http\Controllers\Api\Mentor;

use App\Models\Attendance;
use Illuminate\Http\Request;

/** Daftar dan detail anak bimbingan, setara Mentor\InternController di web. */
class InternController extends MentorApiController
{
    /** Saran nama untuk kotak pencarian: maks. 6 aktif dan 6 alumni. ?q=nama */
    public function searchSuggest(Request $request)
    {
        $mentor = $this->mentor($request);
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return response()->json(['success' => true, 'data' => ['active' => [], 'alumni' => []]]);
        }

        $base = $mentor->interns()->whereHas('user', fn ($u) => $u->where('name', 'like', '%' . mb_substr($q, 0, 100) . '%'));
        $fetch = fn (bool $active) => (clone $base)
            ->where('is_active', $active)
            ->orderBy(\App\Models\User::select('name')->whereColumn('users.id', 'interns.user_id'))
            ->limit(6)
            ->with('user')->get(['id', 'user_id', 'institution'])
            ->map(fn ($i) => ['id' => $i->id, 'name' => $i->name, 'institution' => $i->institution])
            ->values();

        return response()->json([
            'success' => true,
            'data' => ['active' => $fetch(true), 'alumni' => $fetch(false)],
        ]);
    }

    public function index(Request $request)
    {
        $mentor = $this->mentor($request);

        $validated = $request->validate([
            'status' => ['nullable', 'in:active,alumni'],
            'search' => ['nullable', 'string', 'max:100'],
            'institution' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', 'in:name_asc,name_desc,start_desc,start_asc'],
        ]);

        $status = $validated['status'] ?? 'active';
        $base = $mentor->interns();

        if (!empty($validated['search'])) {
            $base->whereHas('user', fn ($u) => $u->where('name', 'like', '%' . $validated['search'] . '%'));
        }
        if (!empty($validated['institution'])) {
            $base->where('institution', $validated['institution']);
        }

        $activeCount = (clone $base)->where('is_active', true)->count();
        $alumniCount = (clone $base)->where('is_active', false)->count();

        $query = (clone $base)
            ->where('is_active', $status === 'active')
            ->withCount(['attendances', 'logbooks', 'microSkills']);

        switch ($validated['sort'] ?? 'name_asc') {
            case 'name_desc':
                $query->orderBy(\App\Models\User::select('name')->whereColumn('users.id', 'interns.user_id'), 'desc');
                break;
            case 'start_desc':
                $query->orderBy('start_date', 'desc')->orderBy(\App\Models\User::select('name')->whereColumn('users.id', 'interns.user_id'));
                break;
            case 'start_asc':
                $query->orderBy('start_date')->orderBy(\App\Models\User::select('name')->whereColumn('users.id', 'interns.user_id'));
                break;
            default:
                $query->orderBy(\App\Models\User::select('name')->whereColumn('users.id', 'interns.user_id'));
        }

        $interns = $query->paginate(15);

        $institutions = $mentor->interns()
            ->whereNotNull('institution')
            ->distinct()
            ->orderBy('institution')
            ->pluck('institution');

        return response()->json([
            'success' => true,
            'data' => collect($interns->items())->map(fn ($i) => $this->internBrief($i) + [
                'start_date' => optional($i->start_date)->toDateString(),
                'end_date' => optional($i->end_date)->toDateString(),
                'attendances_count' => (int) $i->attendances_count,
                'logbooks_count' => (int) $i->logbooks_count,
                'micro_skills_count' => (int) $i->micro_skills_count,
            ])->values(),
            'meta' => $this->meta($interns),
            'counts' => [
                'active' => $activeCount,
                'alumni' => $alumniCount,
            ],
            'institutions' => $institutions,
        ]);
    }

    public function show(Request $request, $id)
    {
        $mentor = $this->mentor($request);
        $intern = $this->ownIntern($mentor, $id);

        $intern->load([
            'user:id,email',
            'attendances' => fn ($q) => $q->orderByDesc('date')->take(30),
            'logbooks' => fn ($q) => $q->orderByDesc('date')->take(15),
            'finalReport',
        ]);

        $statusCounts = Attendance::where('intern_id', $intern->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $hadir = (int) ($statusCounts['hadir'] ?? 0);
        $izin = (int) ($statusCounts['izin'] ?? 0);
        $sakit = (int) ($statusCounts['sakit'] ?? 0);
        $alfa = (int) ($statusCounts['alfa'] ?? 0);
        $totalDays = $hadir + $izin + $sakit + $alfa;

        $logbookTotal = $intern->logbooks()->count();
        $logbookApproved = $intern->logbooks()->where('approval_status', 'approved')->count();

        $report = $intern->finalReport;

        return response()->json([
            'success' => true,
            'data' => [
                'intern' => $this->internBrief($intern) + [
                    'email' => optional($intern->user)->email,
                    'phone' => $intern->phone,
                    'gender' => $intern->gender,
                    'education_level' => $intern->education_level,
                    'start_date' => optional($intern->start_date)->toDateString(),
                    'end_date' => optional($intern->end_date)->toDateString(),
                ],
                'summary' => [
                    'hadir' => $hadir,
                    'izin' => $izin,
                    'sakit' => $sakit,
                    'alfa' => $alfa,
                    'disiplin' => $totalDays > 0 ? round(($hadir / $totalDays) * 100) : 0,
                    'logbook' => $logbookTotal,
                    'logbook_approved' => $logbookApproved,
                    'micro_skill' => $intern->microSkills()->count(),
                ],
                'attendances' => $intern->attendances->map(fn ($a) => [
                    'id' => $a->id,
                    'date' => optional($a->date)->toDateString() ?? $a->date,
                    'status' => $a->status,
                    'check_in' => $a->check_in,
                    'check_out' => $a->check_out,
                    'note' => $a->note,
                    'photo_path' => $a->photo_path,
                    'photo_checkout' => $a->photo_checkout,
                ])->values(),
                'logbooks' => $intern->logbooks->map(fn ($l) => [
                    'id' => $l->id,
                    'date' => optional($l->date)->toDateString(),
                    'activity' => $l->activity,
                    'approval_status' => $l->approval_status,
                    'has_photo' => (bool) $l->photo_path,
                ])->values(),
                'final_report' => $report ? [
                    'id' => $report->id,
                    'status' => $report->status,
                    'score' => $report->score,
                    'grade' => $report->grade,
                    'needs_revision' => (bool) $report->needs_revision,
                    'submitted_at' => $report->submitted_at,
                ] : null,
            ],
        ]);
    }
}
