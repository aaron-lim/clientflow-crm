<?php

namespace App\Modules\Crm\Controllers;

use App\Domain\Crm\Actions\CompleteTask;
use App\Domain\Crm\Actions\CreateTask;
use App\Domain\Crm\Actions\UpdateTask;
use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Modules\Crm\Requests\StoreTaskRequest;
use App\Modules\Crm\Requests\TaskIndexRequest;
use App\Modules\Crm\Requests\UpdateTaskRequest;
use App\Modules\Crm\Resources\TaskResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class TaskController extends Controller
{
    public function index(TaskIndexRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Task::class);

        $validated = $request->validated();
        $perPage = (int) ($validated['per_page'] ?? 10);

        $tasks = Task::query()
            ->with(['company', 'contact', 'deal', 'assignedTo'])
            ->when($validated['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($validated['priority'] ?? null, fn ($query, string $priority) => $query->where('priority', $priority))
            ->when($request->boolean('overdue'), function ($query): void {
                $query->where('status', Task::STATUS_PENDING)
                    ->whereDate('due_date', '<', now()->toDateString());
            })
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->orderBy('title')
            ->paginate($perPage)
            ->withQueryString();

        return TaskResource::collection($tasks);
    }

    public function store(StoreTaskRequest $request, CreateTask $createTask): JsonResponse
    {
        Gate::authorize('create', Task::class);

        $task = $createTask->handle($request->validated(), $request->user());

        return (new TaskResource($task->load(['company', 'contact', 'deal', 'assignedTo'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Task $task): TaskResource
    {
        Gate::authorize('view', $task);

        return new TaskResource($task->load(['company', 'contact', 'deal', 'assignedTo']));
    }

    public function update(UpdateTaskRequest $request, Task $task, UpdateTask $updateTask): TaskResource
    {
        Gate::authorize('update', $task);

        $task = $updateTask->handle($task, $request->validated());

        return new TaskResource($task->load(['company', 'contact', 'deal', 'assignedTo']));
    }

    public function complete(Request $request, Task $task, CompleteTask $completeTask): TaskResource
    {
        Gate::authorize('update', $task);

        $task = $completeTask->handle($task, $request->user());

        return new TaskResource($task->load(['company', 'contact', 'deal', 'assignedTo']));
    }

    public function destroy(Task $task): Response
    {
        Gate::authorize('delete', $task);

        $task->delete();

        return response()->noContent();
    }
}
