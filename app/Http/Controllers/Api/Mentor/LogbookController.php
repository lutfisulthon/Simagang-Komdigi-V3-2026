<?php

namespace App\Http\Controllers\Api\Mentor;

use App\Http\Controllers\Api\Concerns\PresentsLinkedTask;
use App\Models\Logbook;
use App\Models\Mentor;
use App\Models\MentorComment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Logbook anak bimbingan: lihat, komentar, setujui. Setara Mentor\LogbookController di web. */
class LogbookController extends MentorApiController
{
    use PresentsLinkedTask;

    public function index(Request $request)
    {
        $mentor = $this->mentor($request);

        $validated = $request->validate([
            'intern_id' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'approval' => ['nullable', 'in:pending,approved'],
        ]);

        $query = Logbook::query()
            ->with(['intern', $this->linkedTaskColumns()])
            ->withCount('comments')
            ->whereIn('intern_id', $this->internIds($mentor)->all() ?: [0]);

        if (!empty($validated['intern_id'])) {
            $query->where('intern_id', $validated['intern_id']);
        }
        if (!empty($validated['date_from'])) {
            $query->whereDate('date', '>=', $validated['date_from']);
        }
        if (!empty($validated['date_to'])) {
            $query->whereDate('date', '<=', $validated['date_to']);
        }
        if (($validated['approval'] ?? null) === 'approved') {
            $query->where('approval_status', 'approved');
        } elseif (($validated['approval'] ?? null) === 'pending') {
            $query->where(fn ($q) => $q->whereNull('approval_status')->orWhere('approval_status', '!=', 'approved'));
        }

        $logbooks = $query->orderByDesc('date')->orderByDesc('created_at')->paginate(20);

        return response()->json([
            'success' => true,
            'data' => collect($logbooks->items())->map(fn ($l) => $this->present($l))->values(),
            'meta' => $this->meta($logbooks),
            'interns' => $this->internOptions($mentor),
        ]);
    }

    public function show(Request $request, $id)
    {
        $mentor = $this->mentor($request);
        $logbook = $this->ownLogbook($mentor, $id);

        return response()->json([
            'success' => true,
            'data' => $this->presentDetail($logbook),
        ]);
    }

    public function comment(Request $request, $id)
    {
        $mentor = $this->mentor($request);
        $logbook = $this->ownLogbook($mentor, $id);

        $data = $request->validate([
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($mentor, $logbook, $data) {
            MentorComment::create([
                'mentor_id' => $mentor->id,
                'logbook_id' => $logbook->id,
                'comment' => $data['comment'],
            ]);
            $logbook->touch();
        });

        return response()->json([
            'success' => true,
            'message' => 'Komentar berhasil ditambahkan.',
            'data' => $this->presentDetail($logbook->fresh()),
        ]);
    }

    public function approve(Request $request, $id)
    {
        $mentor = $this->mentor($request);
        $logbook = $this->ownLogbook($mentor, $id);

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($mentor, $logbook, $data) {
            $logbook->update([
                'approval_status' => 'approved',
                'approved_by' => $mentor->id,
                'approved_at' => now(),
                'approval_note' => $data['note'] ?? null,
            ]);

            if (!empty($data['note'])) {
                MentorComment::create([
                    'mentor_id' => $mentor->id,
                    'logbook_id' => $logbook->id,
                    'comment' => $data['note'],
                ]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'Logbook disetujui.',
            'data' => $this->presentDetail($logbook->fresh()),
        ]);
    }

    public function servePhoto(Request $request, $filename)
    {
        $mentor = $this->mentor($request);
        $internIds = $this->internIds($mentor)->all();

        return $this->servePrivateFile('logbook-photos', $filename, function ($path) use ($internIds) {
            return Logbook::whereIn('intern_id', $internIds ?: [0])->where('photo_path', $path)->exists();
        });
    }

    private function ownLogbook(Mentor $mentor, $id): Logbook
    {
        return Logbook::whereKey($id)
            ->whereIn('intern_id', $this->internIds($mentor)->all() ?: [0])
            ->firstOr(fn () => $this->notFound('Logbook tidak ditemukan.'));
    }

    private function present(Logbook $logbook): array
    {
        return [
            'id' => $logbook->id,
            'date' => optional($logbook->date)->toDateString(),
            'activity' => $logbook->activity,
            'photo_path' => $logbook->photo_path,
            'approval_status' => $logbook->approval_status,
            'approved_at' => $logbook->approved_at,
            'comments_count' => (int) ($logbook->comments_count ?? 0),
            'task' => $this->presentLinkedTask($logbook->task),
            'created_at' => $logbook->created_at,
            'intern' => $this->internBrief($logbook->intern),
        ];
    }

    private function presentDetail(Logbook $logbook): array
    {
        $logbook->load(['intern', 'approver', $this->linkedTaskColumns(), 'comments' => fn ($q) => $q->with('mentor')->orderBy('created_at')]);

        return [
            'id' => $logbook->id,
            'date' => optional($logbook->date)->toDateString(),
            'activity' => $logbook->activity,
            'photo_path' => $logbook->photo_path,
            'approval_status' => $logbook->approval_status,
            'approved_at' => $logbook->approved_at,
            'approval_note' => $logbook->approval_note,
            'approver_name' => optional($logbook->approver)->name,
            'task' => $this->presentLinkedTask($logbook->task),
            'created_at' => $logbook->created_at,
            'updated_at' => $logbook->updated_at,
            'intern' => $this->internBrief($logbook->intern),
            'comments' => $logbook->comments->map(fn ($c) => [
                'id' => $c->id,
                'comment' => $c->comment,
                'mentor_name' => optional($c->mentor)->name,
                'created_at' => $c->created_at,
            ])->values(),
        ];
    }
}
