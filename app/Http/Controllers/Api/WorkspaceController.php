<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Intern;
use App\Models\Task;
use App\Models\TaskLabel;
use App\Models\Tenant;
use App\Models\Workspace;
use App\Services\WorkspacePresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Versi JSON halaman daftar dan detail kelompok Workspace untuk aplikasi mobile.
 * Halaman web (WorkspacePageController@index/show) mengirim data yang sama lewat view Blade;
 * endpoint tugas, channel, dan pesan dipakai bersama lewat routes/workspace-json.php.
 */
class WorkspaceController extends Controller
{
    public function __construct(private WorkspacePresenter $presenter)
    {
    }

    /** GET /api/workspace — kelompok yang diikuti user: aktif dulu, lalu yang selesai. */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Workspace::class);

        $user = $request->user();
        $kantor = $user->kantorPantauan();

        $workspaces = Workspace::query()
            ->when($kantor !== null, fn ($q) => Tenant::saringKantor($q, $kantor), fn ($q) => $q->whereHas(
                'members',
                fn ($m) => $m->where('users.id', $user->id)->whereNull('workspace_members.left_at')
            ))
            ->orderBy('is_archived')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        $this->presenter->preloadDeadlines($workspaces->pluck('id')->all());

        return response()->json([
            'data' => $workspaces->map(fn (Workspace $w) => $this->presenter->workspace($w, $user))->values(),
        ]);
    }

    /** GET /api/workspace/{workspace} — info kelompok, anggota, channel, sprint, label, dan hak akses. */
    public function show(Request $request, Workspace $workspace): JsonResponse
    {
        $this->authorize('view', $workspace);

        $user = $request->user();
        $gate = Gate::forUser($user);
        $isManager = ! $user->isIndustri() && ($user->kantorPantauan() !== null || $user->isMentor());

        // Sama dengan halaman web: intern hanya boleh membuat tugas bila memimpin sprint yang belum selesai.
        $leadsSprint = $user->isIntern() && $user->intern && $workspace->type !== 'intern'
            && $workspace->sprints()->where('leader_intern_id', $user->intern->id)->whereIn('status', ['planned', 'active'])->exists();

        $teamId = $workspace->labelTeamId();

        return response()->json([
            'data' => [
                'workspace' => $this->presenter->workspace($workspace, $user),
                'members' => $this->presenter->members($workspace),
                'channels' => $this->presenter->channels($workspace, $user),
                'sprints' => $workspace->sprints()->with('leader')->get()->map(fn ($s) => $this->presenter->sprint($s))->all(),
                'epics' => $workspace->epics()->get()->map(fn ($e) => $this->presenter->epic($e))->all(),
                'labels' => $teamId
                    ? TaskLabel::where('team_id', $teamId)->orderBy('name')->get(['id', 'name', 'color'])->toArray()
                    : [],
                'assignable_interns' => $this->assignableInterns($workspace),
                'can' => [
                    'create_task' => $gate->allows('create', [Task::class, $workspace]) && (! $user->isIntern() || $leadsSprint),
                    'manage_labels' => $isManager && ! $workspace->is_archived,
                    'manage_sprints' => $gate->allows('manageSprints', $workspace),
                ],
            ],
        ]);
    }

    /** Intern yang boleh di-assign: sama dengan WorkspacePageController::assignableInterns. */
    private function assignableInterns(Workspace $workspace): array
    {
        $query = $workspace->type === 'intern'
            ? Intern::where('id', $workspace->intern_id)
            : Intern::whereIn('user_id', DB::table('workspace_members')
                ->where('workspace_id', $workspace->id)->whereNull('left_at')->where('role', 'member')->pluck('user_id'));

        return $query->orderBy(\App\Models\User::select('name')->whereColumn('users.id', 'interns.user_id'))->get()->map(fn (Intern $i) => $this->presenter->intern($i))->all();
    }
}
