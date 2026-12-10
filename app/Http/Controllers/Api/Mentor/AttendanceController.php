<?php

namespace App\Http\Controllers\Api\Mentor;

use App\Models\Attendance;
use App\Services\HolidayService;
use App\Services\TimeService;
use Illuminate\Http\Request;

/** Rekap absensi anak bimbingan, setara Mentor\AttendanceController di web. */
class AttendanceController extends MentorApiController
{
    public function index(Request $request)
    {
        $mentor = $this->mentor($request);
        $nowWita = TimeService::nowWita();
        $today = $nowWita->toDateString();

        $validated = $request->validate([
            'intern_id' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'status' => ['nullable', 'in:hadir,izin,sakit,alfa'],
        ]);

        $internIds = $this->internIds($mentor);

        $query = Attendance::query()
            ->with('intern')
            ->whereIn('intern_id', $internIds->all() ?: [0]);

        if (!empty($validated['intern_id'])) {
            $query->where('intern_id', $validated['intern_id']);
        }
        if (!empty($validated['date_from'])) {
            $query->whereDate('date', '>=', $validated['date_from']);
        }
        if (!empty($validated['date_to'])) {
            $query->whereDate('date', '<=', $validated['date_to']);
        }
        if (!empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        $attendances = $query->orderByDesc('date')->orderByDesc('created_at')->paginate(20);

        // Peserta aktif yang belum absen hari ini (sama seperti web: hanya di hari kerja
        // dan bila tidak sedang menyaring tanggal / status selain alfa).
        $absentToday = collect();
        $noDateFilter = empty($validated['date_from']) && empty($validated['date_to']);
        $noStatusFilter = empty($validated['status']) || $validated['status'] === 'alfa';

        if (!HolidayService::isHoliday($nowWita) && $noDateFilter && $noStatusFilter) {
            $presentIds = Attendance::whereIn('intern_id', $internIds->all() ?: [0])
                ->whereDate('date', $today)
                ->pluck('intern_id')
                ->all();

            // Hanya peserta yang masih menjalani magang: aktif dan periode magangnya
            // sedang berjalan. Alumni (dilepas atau lewat end_date) tidak perlu absen.
            $absentQuery = $mentor->interns()
                ->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today))
                ->where(fn ($q) => $q->whereNull('start_date')->orWhereDate('start_date', '<=', $today))
                ->whereNotIn('id', $presentIds)
                ->orderBy(\App\Models\User::select('name')->whereColumn('users.id', 'interns.user_id'));

            if (!empty($validated['intern_id'])) {
                $absentQuery->whereKey($validated['intern_id']);
            }

            $absentToday = $absentQuery->get()->map(fn ($i) => $this->internBrief($i))->values();
        }

        return response()->json([
            'success' => true,
            'data' => collect($attendances->items())->map(fn ($a) => [
                'id' => $a->id,
                'date' => optional($a->date)->toDateString(),
                'status' => $a->status,
                'check_in' => $a->check_in,
                'check_out' => $a->check_out,
                'note' => $a->note,
                'photo_path' => $a->photo_path,
                'photo_checkout' => $a->photo_checkout,
                'document_status' => $a->document_status,
                'intern' => $this->internBrief($a->intern),
            ])->values(),
            'meta' => $this->meta($attendances),
            'today' => $today,
            'absent_today' => $absentToday,
            'interns' => $this->internOptions($mentor),
        ]);
    }

    public function servePhoto(Request $request, $filename)
    {
        $mentor = $this->mentor($request);
        $internIds = $this->internIds($mentor)->all();

        return $this->servePrivateFile('attendance-photos', $filename, function ($path) use ($internIds) {
            return Attendance::whereIn('intern_id', $internIds ?: [0])
                ->where(fn ($q) => $q->where('photo_path', $path)->orWhere('photo_checkout', $path))
                ->exists();
        });
    }
}
