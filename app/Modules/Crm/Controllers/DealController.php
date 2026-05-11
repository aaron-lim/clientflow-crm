<?php

namespace App\Modules\Crm\Controllers;

use App\Domain\Crm\Actions\CreateDeal;
use App\Domain\Crm\Actions\UpdateDeal;
use App\Domain\Crm\Actions\UpdateDealStage;
use App\Http\Controllers\Controller;
use App\Models\Deal;
use App\Modules\Crm\Requests\DealIndexRequest;
use App\Modules\Crm\Requests\StoreDealRequest;
use App\Modules\Crm\Requests\UpdateDealRequest;
use App\Modules\Crm\Requests\UpdateDealStageRequest;
use App\Modules\Crm\Resources\DealResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class DealController extends Controller
{
    public function index(DealIndexRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Deal::class);

        $validated = $request->validated();
        $perPage = (int) ($validated['per_page'] ?? 10);

        $deals = Deal::query()
            ->with(['company', 'contact', 'owner'])
            ->when($validated['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhereHas('company', fn ($query) => $query->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($validated['stage'] ?? null, fn ($query, string $stage) => $query->where('stage', $stage))
            ->when($validated['owner_id'] ?? null, fn ($query, int $ownerId) => $query->where('owner_id', $ownerId))
            ->orderByRaw('expected_close_date is null')
            ->orderBy('expected_close_date')
            ->orderBy('title')
            ->paginate($perPage)
            ->withQueryString();

        return DealResource::collection($deals);
    }

    public function store(StoreDealRequest $request, CreateDeal $createDeal): JsonResponse
    {
        Gate::authorize('create', Deal::class);

        $deal = $createDeal->handle($request->validated(), $request->user());

        return (new DealResource($deal->load(['company', 'contact', 'owner'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Deal $deal): DealResource
    {
        Gate::authorize('view', $deal);

        return new DealResource($deal->load(['company', 'contact', 'owner']));
    }

    public function update(UpdateDealRequest $request, Deal $deal, UpdateDeal $updateDeal): DealResource
    {
        Gate::authorize('update', $deal);

        $deal = $updateDeal->handle($deal, $request->validated());

        return new DealResource($deal->load(['company', 'contact', 'owner']));
    }

    public function updateStage(UpdateDealStageRequest $request, Deal $deal, UpdateDealStage $updateDealStage): DealResource
    {
        Gate::authorize('update', $deal);

        $deal = $updateDealStage->handle($deal, $request->validated('stage'), $request->user());

        return new DealResource($deal->load(['company', 'contact', 'owner']));
    }

    public function destroy(Deal $deal): Response
    {
        Gate::authorize('delete', $deal);

        $deal->delete();

        return response()->noContent();
    }
}
