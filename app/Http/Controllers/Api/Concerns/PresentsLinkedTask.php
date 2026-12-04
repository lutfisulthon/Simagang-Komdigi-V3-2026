<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Enums\TaskStatus;
use App\Models\Task;

/** Ringkasan tugas Workspace yang tertaut ke logbook (API mobile). */
trait PresentsLinkedTask
{
    /** Kolom minimum untuk eager load relasi `task` pada logbook. */
    protected function linkedTaskColumns(): string
    {
        return 'task:id,workspace_id,number,title,status,due_at,completed_at';
    }

    protected function presentLinkedTask(?Task $task): ?array
    {
        if (!$task) {
            return null;
        }

        $status = $task->status instanceof TaskStatus ? $task->status : TaskStatus::tryFrom((string) $task->status);

        return [
            'id' => $task->id,
            'code' => $task->code,
            'title' => $task->title,
            'workspace_id' => $task->workspace_id,
            'status' => $status?->value ?? $task->status,
            'status_label' => $status?->label(),
            'due_at' => $task->due_at,
        ];
    }
}
