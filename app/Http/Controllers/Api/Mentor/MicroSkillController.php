<?php

namespace App\Http\Controllers\Api\Mentor;

use App\Models\Intern;
use App\Models\MicroSkill;
use App\Models\MicroSkillSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Mikro skill anak bimbingan: katalog dengan jumlah pengumpulan, daftar
 * pengumpulan per mikro skill, dan peringkat. Setara Mentor\MicroSkillController
 * dan Mentor\MicroSkillLeaderboardController di web.
 */
class MicroSkillController extends MentorApiController
{
    public function index(Request $request)
    {
        $mentor = $this->mentor($request);
        $internIds = $this->internIds($mentor);

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $query = MicroSkill::query()
            ->leftJoin('micro_skill_submissions', function ($join) use ($internIds) {
                $join->on('micro_skill_submissions.title', '=', 'micro_skills.judul_micro');

                if ($internIds->isNotEmpty()) {
                    $join->whereIn('micro_skill_submissions.intern_id', $internIds->all());
                } else {
                    $join->whereRaw('1 = 0');
                }
            })
            ->select('micro_skills.*', DB::raw('COUNT(micro_skill_submissions.id) as total'));

        if (!empty($validated['q'])) {
            $query->where('micro_skills.judul_micro', 'like', '%' . $validated['q'] . '%');
        }

        $microSkills = $query
            ->groupBy('micro_skills.id', 'micro_skills.judul_micro', 'micro_skills.link_micro', 'micro_skills.created_at', 'micro_skills.updated_at')
            ->orderByDesc('total')
            ->orderByDesc('micro_skills.created_at')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => collect($microSkills->items())->map(fn ($m) => [
                'id' => $m->id,
                'title' => $m->judul_micro,
                'link' => $m->link_micro,
                'total' => (int) $m->total,
            ])->values(),
            'meta' => $this->meta($microSkills),
            'total_submissions' => MicroSkillSubmission::whereIn('intern_id', $internIds->all() ?: [0])->count(),
        ]);
    }

    public function show(Request $request, $id)
    {
        $mentor = $this->mentor($request);
        $micro = MicroSkill::whereKey($id)->firstOr(fn () => $this->notFound('Mikro skill tidak ditemukan.'));

        $submissions = MicroSkillSubmission::with('intern')
            ->where('title', $micro->judul_micro)
            ->whereIn('intern_id', $this->internIds($mentor)->all() ?: [0])
            ->orderByDesc('created_at')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => [
                'micro_skill' => [
                    'id' => $micro->id,
                    'title' => $micro->judul_micro,
                    'link' => $micro->link_micro,
                ],
                'submissions' => collect($submissions->items())->map(fn ($s) => [
                    'id' => $s->id,
                    'title' => $s->title,
                    'description' => $s->description,
                    'photo_path' => $s->photo_path,
                    'status' => $s->status,
                    'submitted_at' => $s->submitted_at,
                    'created_at' => $s->created_at,
                    'intern' => $this->internBrief($s->intern),
                ])->values(),
            ],
            'meta' => $this->meta($submissions),
        ]);
    }

    public function leaderboard(Request $request)
    {
        $mentor = $this->mentor($request);

        $rows = Intern::join('users', 'interns.user_id', '=', 'users.id')
            ->leftJoin('micro_skill_submissions', 'interns.id', '=', 'micro_skill_submissions.intern_id')
            ->whereIn('interns.id', $this->internIds($mentor)->all() ?: [0])
            ->select('interns.id as intern_id', 'users.name', 'interns.institution', 'interns.photo_path', 'interns.is_active', DB::raw('COUNT(micro_skill_submissions.id) as total'))
            ->groupBy('interns.id', 'users.name', 'interns.institution', 'interns.photo_path', 'interns.is_active')
            ->orderByDesc('total')
            ->orderBy('users.name')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => collect($rows->items())->map(fn ($r) => [
                'intern_id' => $r->intern_id,
                'name' => $r->name,
                'institution' => $r->institution,
                'photo_path' => $r->photo_path,
                'is_active' => (bool) $r->is_active,
                'total' => (int) $r->total,
            ])->values(),
            'meta' => $this->meta($rows),
        ]);
    }

    public function servePhoto(Request $request, $filename)
    {
        $mentor = $this->mentor($request);
        $internIds = $this->internIds($mentor)->all();

        return $this->servePrivateFile('micro-skills', $filename, function ($path) use ($internIds) {
            return MicroSkillSubmission::whereIn('intern_id', $internIds ?: [0])->where('photo_path', $path)->exists();
        });
    }
}
