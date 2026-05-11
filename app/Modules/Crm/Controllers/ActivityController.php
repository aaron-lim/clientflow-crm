<?php

namespace App\Modules\Crm\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Modules\Crm\Requests\ActivityIndexRequest;
use App\Modules\Crm\Resources\ActivityResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ActivityController extends Controller
{
    public function index(ActivityIndexRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Activity::class);

        $validated = $request->validated();
        $perPage = (int) ($validated['per_page'] ?? 15);

        $activities = Activity::query()
            ->with(['user', 'subject'])
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return ActivityResource::collection($activities);
    }
}
