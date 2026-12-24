<?php

namespace App\Policies;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Policies\Concerns\ChecksWorkspaceAccess;
use Illuminate\Support\Facades\DB;

class TaskPolicy
{
    use ChecksWorkspaceAccess;

    /** @var array<string, bool> */
    private array $leaderCache = [];

    public function view(User $user, Task $task): bool
    {
        return $this->canViewWorkspace($user, $task->workspace);
    }

    /*
     * Admin hanya memantau tugas: boleh melihat dan berkomentar, tetapi tidak membuat, mengubah, memindahkan,
     * mereview, menghapus, membagi, memperpanjang deadline, atau mencentang checklist. Semua itu urusan mentor
     * workspace (dan intern sesuai batasnya). Keputusan ini mengubah tabel hak akses di PRD (semula admin ✓).
     */

    /**
     * Mentor workspace boleh membuat tugas. Intern hanya boleh membuat
     * to-do pribadi di Space-nya sendiri atau tugas di sprint yang ia pimpin.
     *
     * Pemakaian: $user->can('create', [Task::class, $workspace])
     */
    public function create(User $user, Workspace $workspace): bool
    {
        if ($workspace->is_archived) {
            return false;
        }

        if ($this->isWorkspaceMentor($user, $workspace)) {
            return true;
        }

        if ($this->isOwnSpace($user, $workspace) && $this->canWrite($user, $workspace)) {
            return true;
        }

        // Ketua sprint (intern) menyusun tugas di sprint yang ia pimpin; sprint tujuannya dicek di TaskController::store.
        return $this->leadsOpenSprint($user, $workspace) && $this->canWrite($user, $workspace);
    }

    public function update(User $user, Task $task): bool
    {
        $workspace = $task->workspace;

        if ($workspace->is_archived) {
            return false;
        }

        if ($this->isWorkspaceMentor($user, $workspace)) {
            return true;
        }

        // Intern mengubah to-do pribadi yang ia buat sendiri, atau tugas di sprint yang ia pimpin.
        if ($this->isSprintLeader($user, $task) && $this->canWrite($user, $workspace)) {
            return true;
        }

        return $this->isOwnSpace($user, $workspace)
            && $task->created_by === $user->id
            && $this->canWrite($user, $workspace);
    }

    /** Soft delete: mentor untuk tugas buatannya, atau ketua sprint untuk tugas buatannya. Admin dan intern lain tidak boleh. */
    public function delete(User $user, Task $task): bool
    {
        if ($this->isWorkspaceMentor($user, $task->workspace) && $task->created_by === $user->id) {
            return true;
        }

        // Ketua sprint hanya menghapus tugas yang ia buat sendiri di sprint yang ia pimpin.
        return $task->created_by === $user->id
            && $this->isSprintLeader($user, $task)
            && $this->canWrite($user, $task->workspace);
    }

    /**
     * Pindah status / posisi di board.
     * Mentor workspace bebas. Intern hanya pada tugas yang di-assign ke dia, dan hanya
     * sampai Review: Selesai dan Revisi hanya lewat review mentor. Admin tidak memindahkan kartu.
     *
     * Pemakaian: $user->can('updateStatus', [$task, TaskStatus::Review])
     */
    public function updateStatus(User $user, Task $task, TaskStatus $to): bool
    {
        $workspace = $task->workspace;

        if ($workspace->is_archived) {
            return false;
        }

        if ($this->isWorkspaceMentor($user, $workspace)) {
            return true;
        }

        if (! $user->isIntern() || ! $this->canWrite($user, $workspace) || ! $this->isAssignee($user, $task)) {
            return false;
        }

        // Dari Review dan Selesai hanya mentor yang memutuskan.
        if (! in_array($task->status, [TaskStatus::Todo, TaskStatus::InProgress, TaskStatus::Revision], true)) {
            return false;
        }

        $allowedTargets = [TaskStatus::Todo, TaskStatus::InProgress, TaskStatus::Review];
        if (! in_array($to, $allowedTargets, true)) {
            return false;
        }

        // Revisi kembali ke In Progress, bukan loncat ke Review atau To Do.
        if ($task->status === TaskStatus::Revision && $to !== TaskStatus::InProgress) {
            return false;
        }

        return true;
    }

    /** Menandai Selesai atau Revisi: hanya mentor workspace. Status Review dicek di controller. */
    public function review(User $user, Task $task): bool
    {
        $workspace = $task->workspace;

        if ($workspace->is_archived) {
            return false;
        }

        return $this->isWorkspaceMentor($user, $workspace);
    }

    /**
     * Membagi tugas ke anggota: mentor workspace, atau intern yang menjadi ketua sprint tugas itu
     * (selama sprint belum selesai). Tugas di Space pribadi tidak dibagi.
     */
    public function assign(User $user, Task $task): bool
    {
        $workspace = $task->workspace;

        if ($workspace->is_archived || $workspace->type === 'intern') {
            return false;
        }

        if ($this->isWorkspaceMentor($user, $workspace)) {
            return true;
        }

        return $this->isSprintLeader($user, $task) && $this->canWrite($user, $workspace);
    }

    /** Perpanjang deadline: mentor workspace, selama tugas belum Selesai. */
    public function extendDeadline(User $user, Task $task): bool
    {
        $workspace = $task->workspace;

        if ($workspace->is_archived || $task->status === TaskStatus::Done) {
            return false;
        }

        return $this->isWorkspaceMentor($user, $workspace);
    }

    /** Mencentang checklist: mentor workspace, atau intern yang di-assign. */
    public function updateChecklist(User $user, Task $task): bool
    {
        $workspace = $task->workspace;

        if ($workspace->is_archived) {
            return false;
        }

        if ($this->isWorkspaceMentor($user, $workspace)) {
            return true;
        }

        return $user->isIntern() && $this->canWrite($user, $workspace) && $this->isAssignee($user, $task);
    }

    /** Komentar tugas: semua anggota yang boleh menulis di workspace. */
    public function comment(User $user, Task $task): bool
    {
        $workspace = $task->workspace;

        if ($this->isWorkspaceAdmin($user, $workspace->tenant_id)) {
            return ! $workspace->is_archived;
        }

        return $this->view($user, $task) && $this->canWrite($user, $workspace);
    }

    private function canViewWorkspace(User $user, Workspace $workspace): bool
    {
        if ($this->memantau($user, $workspace->tenant_id)) {
            return true;
        }

        return $this->canUseWorkspace($user) && $this->isMember($user, $workspace);
    }

    /** Intern ini memimpin sprint yang belum selesai di workspace tim ini. */
    private function leadsOpenSprint(User $user, Workspace $workspace): bool
    {
        $internId = optional($user->intern)->id;

        if (! $internId || $workspace->type === 'intern') {
            return false;
        }

        return $this->leaderCache['ws:' . $internId . ':' . $workspace->id] ??= DB::table('sprints')
            ->where('workspace_id', $workspace->id)
            ->where('leader_intern_id', $internId)
            ->whereIn('status', ['planned', 'active'])
            ->exists();
    }

    private function isSprintLeader(User $user, Task $task): bool
    {
        $internId = optional($user->intern)->id;

        if (! $internId || $task->sprint_id === null) {
            return false;
        }

        $key = $internId . ':' . $task->sprint_id;

        return $this->leaderCache[$key] ??= DB::table('sprints')
            ->where('id', $task->sprint_id)
            ->where('leader_intern_id', $internId)
            ->whereIn('status', ['planned', 'active'])
            ->exists();
    }

    private function isAssignee(User $user, Task $task): bool
    {
        $internId = optional($user->intern)->id;

        return $internId
            && DB::table('task_assignees')
                ->where('task_id', $task->id)
                ->where('intern_id', $internId)
                ->exists();
    }
}
