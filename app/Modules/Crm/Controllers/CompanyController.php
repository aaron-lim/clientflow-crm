<?php

namespace App\Modules\Crm\Controllers;

use App\Domain\Crm\Actions\CreateCompany;
use App\Domain\Crm\Actions\UpdateCompany;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Modules\Crm\Requests\CompanyIndexRequest;
use App\Modules\Crm\Requests\StoreCompanyRequest;
use App\Modules\Crm\Requests\UpdateCompanyRequest;
use App\Modules\Crm\Resources\CompanyResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class CompanyController extends Controller
{
    public function index(CompanyIndexRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Company::class);

        $validated = $request->validated();
        $perPage = (int) ($validated['per_page'] ?? 10);

        $companies = Company::query()
            ->with('owner')
            ->when($validated['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($validated['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        return CompanyResource::collection($companies);
    }

    public function store(StoreCompanyRequest $request, CreateCompany $createCompany): JsonResponse
    {
        Gate::authorize('create', Company::class);

        $company = $createCompany->handle($request->validated(), $request->user());

        return (new CompanyResource($company->load('owner')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Company $company): CompanyResource
    {
        Gate::authorize('view', $company);

        return new CompanyResource($company->load('owner'));
    }

    public function update(UpdateCompanyRequest $request, Company $company, UpdateCompany $updateCompany): CompanyResource
    {
        Gate::authorize('update', $company);

        $company = $updateCompany->handle($company, $request->validated());

        return new CompanyResource($company->load('owner'));
    }

    public function destroy(Company $company): Response
    {
        Gate::authorize('delete', $company);

        $company->delete();

        return response()->noContent();
    }
}
