<?php

namespace App\Domain\Crm\Actions;

use App\Models\Task;
use App\Models\User;

class CreateTask
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, User $assignee): Task
    {
        $data['assigned_to'] ??= $assignee->id;

        return Task::query()->create($data);
    }
}
