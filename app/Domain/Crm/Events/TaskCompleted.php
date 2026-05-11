<?php

namespace App\Domain\Crm\Events;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskCompleted
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public Task $task,
        public ?User $user = null,
    ) {}
}
