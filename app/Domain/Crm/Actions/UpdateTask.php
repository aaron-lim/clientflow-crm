<?php

namespace App\Domain\Crm\Actions;

use App\Models\Task;

class UpdateTask
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Task $task, array $data): Task
    {
        $task->update($data);

        return $task;
    }
}
