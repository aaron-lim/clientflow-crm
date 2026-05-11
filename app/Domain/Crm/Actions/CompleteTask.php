<?php

namespace App\Domain\Crm\Actions;

use App\Domain\Crm\Events\TaskCompleted;
use App\Models\Task;
use App\Models\User;

class CompleteTask
{
    public function handle(Task $task, ?User $user = null): Task
    {
        $wasCompleted = $task->status === Task::STATUS_COMPLETED;

        $task->update([
            'status' => Task::STATUS_COMPLETED,
            'completed_at' => $task->completed_at ?? now(),
        ]);

        if (! $wasCompleted) {
            event(new TaskCompleted($task, $user));
        }

        return $task;
    }
}
