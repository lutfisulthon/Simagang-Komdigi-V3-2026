<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\PresentsLinkedTask;
use App\Http\Controllers\Api\Concerns\ResolvesIntern;
use App\Http\Controllers\Controller;
use App\Models\Intern;
use App\Models\Logbook;
use App\Services\WorkspaceDashboardService;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Illuminate\Support\Str;

class LogbookController extends Controller
{
    use ResolvesIntern, PresentsLinkedTask;

    /**
     * Pilihan "Tugas terkait" untuk form logbook: tugas Workspace yang ditugaskan ke peserta,
     * belum selesai atau selesai dalam 14 hari terakhir (sama dengan web).
     * ?logbook_id= untuk form edit: tugas yang sudah tertaut tetap ikut muncul.
     */
    public function tasks(Request $request, WorkspaceDashboardService $workspace)
    {
        $intern = $this->currentIntern($request);

        $current = null;
        if ($request->filled('logbook_id')) {
            $current = Logbook::where('id', $request->query('logbook_id'))->where('intern_id', $intern->id)->value('task_id');
        }

        return response()->json([
            'success' => true,
            'data' => $workspace->linkableTasks($intern, $current)
                ->map(fn ($task) => $this->presentLinkedTask($task))
                ->values(),
        ]);
    }

    public function index(Request $request)
    {
        $intern = $this->currentIntern($request);

        $logbooks = Logbook::with($this->linkedTaskColumns())
            ->where('intern_id', $intern->id)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        // Convert the paginated items to array to append photo URLs if needed
        $items = collect($logbooks->items())->map(function ($item) {
            // Because photos are private, in a real API we might need a signed URL
            // For now we'll just return the raw path or a route for mobile to fetch
            // using the Bearer token (similar to attendance).
            $item->photo_url = $item->photo_path ? url('api/logbooks/photo/' . basename($item->photo_path)) : null;
            return $this->withTask($item);
        });

        return response()->json([
            'success' => true,
            'data' => $items,
            'meta' => [
                'current_page' => $logbooks->currentPage(),
                'last_page' => $logbooks->lastPage(),
                'total' => $logbooks->total(),
            ]
        ]);
    }

    /** Detail satu logbook milik sendiri, termasuk komentar dan status persetujuan mentor. */
    public function show(Request $request, $id)
    {
        $intern = $this->currentIntern($request);

        $logbook = Logbook::with(['comments.mentor:id,name', 'approver:id,name', $this->linkedTaskColumns()])
            ->where('id', $id)
            ->where('intern_id', $intern->id)
            ->first();

        if (!$logbook) {
            return response()->json(['success' => false, 'message' => 'Logbook tidak ditemukan.'], 404);
        }

        $logbook->photo_url = $logbook->photo_path ? url('api/logbooks/photo/' . basename($logbook->photo_path)) : null;

        return response()->json([
            'success' => true,
            'data' => $this->withTask($logbook),
        ]);
    }

    public function store(Request $request, WorkspaceDashboardService $workspace)
    {
        $intern = $this->currentIntern($request);

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'activity' => ['required', 'string', 'max:1000'],
            // Tugas terkait (opsional): hanya tugas Workspace yang ditugaskan ke peserta ini.
            'task_id' => $this->taskRule($workspace, $intern),
            'photo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'max:4096'
            ],
        ]);

        $data = [
            'intern_id' => $intern->id,
            'date' => $validated['date'],
            'activity' => $validated['activity'],
            'task_id' => $validated['task_id'] ?? null,
        ];

        if ($request->hasFile('photo')) {
            $photo = $request->file('photo');
            $allowedMimeTypes = ['image/jpeg', 'image/png'];

            if (!in_array($photo->getMimeType(), $allowedMimeTypes)) {
                return response()->json(['success' => false, 'message' => 'Tipe file tidak valid.'], 400);
            }

            if ($photo->isValid() && $photo->getError() === UPLOAD_ERR_OK) {
                try {
                    $filename = Str::uuid() . '.jpg';
                    $path = 'private/logbook-photos/' . $filename;
                    $destinationPath = storage_path('app/private/logbook-photos');

                    if (!file_exists($destinationPath)) mkdir($destinationPath, 0755, true);

                    $manager = new ImageManager(new Driver());
                    $image = $manager->read($photo)->toJpeg(80);

                    Storage::disk('local')->put($path, (string) $image);
                    $data['photo_path'] = $path;
                } catch (\Exception $e) {
                    return response()->json(['success' => false, 'message' => 'Gagal upload foto: ' . $e->getMessage()], 500);
                }
            }
        }

        $logbook = Logbook::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Logbook berhasil disimpan.',
            'data' => $this->withTask($logbook->load($this->linkedTaskColumns())),
        ]);
    }

    public function update(Request $request, $id, WorkspaceDashboardService $workspace)
    {
        $intern = $this->currentIntern($request);
        $logbook = Logbook::where('id', $id)->where('intern_id', $intern->id)->firstOrFail();

        $validated = $request->validate([
            'date' => ['required', 'date'],
            'activity' => ['required', 'string', 'max:1000'],
            'task_id' => $this->taskRule($workspace, $intern, $logbook->task_id),
            'photo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'max:4096'
            ],
        ]);

        $data = [
            'date' => $validated['date'],
            'activity' => $validated['activity'],
        ];

        // Tautan tugas hanya berubah jika field dikirim (kosong/null = lepas tautan), sama dengan web.
        if ($request->has('task_id')) {
            $data['task_id'] = $validated['task_id'] ?? null;
        }

        if ($request->hasFile('photo')) {
            if ($logbook->photo_path) {
                $oldPath = storage_path('app/' . $logbook->photo_path);
                if (file_exists($oldPath)) {
                    unlink($oldPath);
                }
            }

            $photo = $request->file('photo');
            $allowedMimeTypes = ['image/jpeg', 'image/png'];

            if (!in_array($photo->getMimeType(), $allowedMimeTypes)) {
                return response()->json(['success' => false, 'message' => 'Tipe file tidak valid.'], 400);
            }

            if ($photo->isValid() && $photo->getError() === UPLOAD_ERR_OK) {
                try {
                    $filename = Str::uuid() . '.jpg';
                    $path = 'private/logbook-photos/' . $filename;
                    $destinationPath = storage_path('app/private/logbook-photos');

                    if (!file_exists($destinationPath)) mkdir($destinationPath, 0755, true);

                    $manager = new ImageManager(new Driver());
                    $image = $manager->read($photo)->toJpeg(80);

                    Storage::disk('local')->put($path, (string) $image);
                    $data['photo_path'] = $path;
                } catch (\Exception $e) {
                    return response()->json(['success' => false, 'message' => 'Gagal upload foto: ' . $e->getMessage()], 500);
                }
            }
        }

        $logbook->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Logbook berhasil diperbarui.',
            'data' => $this->withTask($logbook->fresh()->load($this->linkedTaskColumns())),
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $intern = $this->currentIntern($request);
        $logbook = Logbook::where('id', $id)->where('intern_id', $intern->id)->firstOrFail();

        if ($logbook->photo_path) {
            $photoPath = storage_path('app/' . $logbook->photo_path);
            if (file_exists($photoPath)) {
                unlink($photoPath);
            }
        }

        $logbook->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logbook berhasil dihapus.'
        ]);
    }

    private function taskRule(WorkspaceDashboardService $workspace, Intern $intern, ?int $currentTaskId = null): array
    {
        return ['nullable', 'integer', Rule::in($workspace->linkableTasks($intern, $currentTaskId)->pluck('id')->all())];
    }

    /** Ganti relasi `task` mentah dengan ringkasan tugas (code, judul, status). */
    private function withTask(Logbook $logbook): Logbook
    {
        $task = $logbook->relationLoaded('task') ? $logbook->task : null;
        $logbook->unsetRelation('task');
        $logbook->setAttribute('task', $this->presentLinkedTask($task));

        return $logbook;
    }

    public function servePhoto(Request $request, $filename)
    {
        $intern = $this->currentIntern($request);
        
        if ($filename !== basename($filename)) {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }

        $filePath = storage_path('app/private/logbook-photos/' . $filename);

        if (!file_exists($filePath)) {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }

        $logbook = Logbook::where('photo_path', 'private/logbook-photos/' . $filename)
            ->where('intern_id', $intern->id)
            ->first();

        if (!$logbook) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return response()->file($filePath);
    }
}
