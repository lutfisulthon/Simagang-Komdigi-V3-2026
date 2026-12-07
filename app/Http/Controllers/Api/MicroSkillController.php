<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesIntern;
use App\Http\Controllers\Controller;
use App\Models\MicroSkillSubmission;
use App\Models\MicroSkill;
use App\Models\Intern;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
class MicroSkillController extends Controller
{
    use ResolvesIntern;

    public function index(Request $request)
    {
        $intern = $this->currentIntern($request);

        $submissions = MicroSkillSubmission::where('intern_id', $intern->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($sub) {
                $sub->photo_url = $sub->photo_path ? url('api/micro-skills/photo/' . basename($sub->photo_path)) : null;
                return $sub;
            });

        $doneTitles = MicroSkillSubmission::where('intern_id', $intern->id)->pluck('title')->toArray();

        $normalize = function ($str) {
            return strtolower(preg_replace('/\s+/', '', $str ?? ''));
        };

        $doneNormalized = array_map($normalize, $doneTitles);

        $recommendations = MicroSkill::orderBy('created_at', 'desc')->get()
            ->filter(function ($m) use ($doneNormalized, $normalize) {
                return !in_array($normalize($m->judul_micro), $doneNormalized);
            })
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'submissions' => $submissions,
                'recommendations' => $recommendations,
            ]
        ]);
    }

    /**
     * Leaderboard micro skill semua peserta, setara Intern\MicroSkillLeaderboardController di web.
     * Filter: ?status=active|inactive, ?search=nama. Menyertakan peringkat peserta yang login.
     */
    public function leaderboard(Request $request)
    {
        $intern = $this->currentIntern($request);

        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $query = Intern::join('users', 'interns.user_id', '=', 'users.id')
            ->leftJoin('micro_skill_submissions', 'interns.id', '=', 'micro_skill_submissions.intern_id')
            ->select(
                'interns.id as intern_id',
                'users.name',
                'interns.institution',
                'interns.photo_path',
                'interns.is_active',
                DB::raw('COUNT(micro_skill_submissions.id) as total')
            )
            ->groupBy('interns.id', 'users.name', 'interns.institution', 'interns.photo_path', 'interns.is_active');

        if (($validated['status'] ?? null) === 'active') {
            $query->where('interns.is_active', true);
        } elseif (($validated['status'] ?? null) === 'inactive') {
            $query->where('interns.is_active', false);
        }

        if (!empty($validated['search'])) {
            $query->where('users.name', 'like', '%' . trim($validated['search']) . '%');
        }

        $rows = $query->orderByDesc('total')->orderBy('users.name')->paginate(20);
        $offset = ($rows->currentPage() - 1) * $rows->perPage();

        $myTotal = MicroSkillSubmission::where('intern_id', $intern->id)->count();

        return response()->json([
            'success' => true,
            'data' => collect($rows->items())->values()->map(fn ($r, $i) => [
                'rank' => $offset + $i + 1,
                'intern_id' => $r->intern_id,
                'name' => $r->name,
                'institution' => $r->institution,
                'photo_path' => $r->photo_path,
                'is_active' => (bool) $r->is_active,
                'total' => (int) $r->total,
                'is_me' => (int) $r->intern_id === (int) $intern->id,
            ]),
            'meta' => [
                'current_page' => $rows->currentPage(),
                'last_page' => $rows->lastPage(),
                'per_page' => $rows->perPage(),
                'total' => $rows->total(),
            ],
            'me' => [
                'intern_id' => $intern->id,
                'total' => $myTotal,
            ],
        ]);
    }

    public function store(Request $request)
    {
        $intern = $this->currentIntern($request);

        $validated = $request->validate([
            'title' => [
                'required',
                'string',
                'max:255',
                Rule::unique('micro_skill_submissions', 'title')
                    ->where(fn ($query) => $query->where('intern_id', $intern->id)),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'photo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'mimetypes:image/jpeg,image/png',
                'max:4096'
            ],
        ]); 

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photo = $request->file('photo');

            $allowedMimeTypes = [
                'image/jpeg',
                'image/png',
            ];

            if (!in_array($photo->getMimeType(), $allowedMimeTypes)) {
                return response()->json(['success' => false, 'message' => 'Tipe file tidak valid.'], 400);
            }

            if ($photo->isValid() && $photo->getError() === UPLOAD_ERR_OK) {
                try {
                    $filename = Str::uuid() . '.jpg';
                    $destinationPath = storage_path('app/private/micro-skills');

                    if (!file_exists($destinationPath)) {
                        mkdir($destinationPath, 0755, true);
                    }

                    $manager = new ImageManager(new Driver());
                    $image = $manager->read($photo)->toJpeg(80);

                    Storage::disk('local')->put(
                        'private/micro-skills/' . $filename,
                        (string) $image
                    );

                    $photoPath = 'private/micro-skills/' . $filename;
                } catch (\Exception $e) {
                    return response()->json(['success' => false, 'message' => 'Gagal upload foto: ' . $e->getMessage()], 500);
                }
            }
        }

        $submission = MicroSkillSubmission::create([
            'intern_id' => $intern->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'photo_path' => $photoPath,
            'status' => 'approved',
            'submitted_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil diunggah.',
            'data' => $submission
        ]);
    }

    public function update(Request $request, $id)
    {
        $intern = $this->currentIntern($request);
        $submission = MicroSkillSubmission::where('id', $id)->where('intern_id', $intern->id)->firstOrFail();

        $validated = $request->validate([
            'title' => [
                'required',
                'string',
                'max:255',
                Rule::unique('micro_skill_submissions', 'title')
                    ->where(fn ($query) => $query->where('intern_id', $intern->id))
                    ->ignore($submission->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'photo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'mimetypes:image/jpeg,image/png',
                'max:4096'
            ],
        ]);

        if ($request->hasFile('photo')) {
            if ($submission->photo_path) {
                $oldPath = storage_path('app/' . $submission->photo_path);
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
                    $destinationPath = storage_path('app/private/micro-skills');

                    if (!file_exists($destinationPath)) mkdir($destinationPath, 0755, true);

                    $manager = new ImageManager(new Driver());
                    $image = $manager->read($photo)->toJpeg(80);

                    Storage::disk('local')->put(
                        'private/micro-skills/' . $filename,
                        (string) $image
                    );

                    $validated['photo_path'] = 'private/micro-skills/' . $filename;
                } catch (\Exception $e) {
                    return response()->json(['success' => false, 'message' => 'Gagal upload foto: ' . $e->getMessage()], 500);
                }
            }
        }

        $submission->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'photo_path' => $validated['photo_path'] ?? $submission->photo_path,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil diperbarui.',
            'data' => $submission
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $intern = $this->currentIntern($request);
        $submission = MicroSkillSubmission::where('id', $id)->where('intern_id', $intern->id)->firstOrFail();

        if ($submission->photo_path) {
            $photoPath = storage_path('app/' . $submission->photo_path);
            if (file_exists($photoPath)) {
                unlink($photoPath);
            }
        }

        $submission->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil dihapus.'
        ]);
    }

    public function servePhoto(Request $request, $filename)
    {
        $intern = $this->currentIntern($request);
        
        if ($filename !== basename($filename)) {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }

        $filePath = storage_path('app/private/micro-skills/' . $filename);

        if (!file_exists($filePath)) {
            return response()->json(['success' => false, 'message' => 'Not found'], 404);
        }

        $submission = MicroSkillSubmission::where('photo_path', 'private/micro-skills/' . $filename)
            ->where('intern_id', $intern->id)
            ->first();

        if (!$submission) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return response()->file($filePath);
    }
}
