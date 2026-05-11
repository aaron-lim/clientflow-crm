<?php

namespace App\Modules\Crm\Controllers;

use App\Domain\Crm\Actions\CreateContact;
use App\Domain\Crm\Actions\UpdateContact;
use App\Http\Controllers\Controller;
use App\Models\Contact;
use App\Modules\Crm\Requests\ContactIndexRequest;
use App\Modules\Crm\Requests\StoreContactRequest;
use App\Modules\Crm\Requests\UpdateContactRequest;
use App\Modules\Crm\Resources\ContactResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class ContactController extends Controller
{
    public function index(ContactIndexRequest $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Contact::class);

        $validated = $request->validated();
        $perPage = (int) ($validated['per_page'] ?? 10);

        $contacts = Contact::query()
            ->with(['company', 'owner'])
            ->when($validated['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($validated['company_id'] ?? null, fn ($query, int $companyId) => $query->where('company_id', $companyId))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate($perPage)
            ->withQueryString();

        return ContactResource::collection($contacts);
    }

    public function store(StoreContactRequest $request, CreateContact $createContact): JsonResponse
    {
        Gate::authorize('create', Contact::class);

        $contact = $createContact->handle($request->validated(), $request->user());

        return (new ContactResource($contact->load(['company', 'owner'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Contact $contact): ContactResource
    {
        Gate::authorize('view', $contact);

        return new ContactResource($contact->load(['company', 'owner']));
    }

    public function update(UpdateContactRequest $request, Contact $contact, UpdateContact $updateContact): ContactResource
    {
        Gate::authorize('update', $contact);

        $contact = $updateContact->handle($contact, $request->validated());

        return new ContactResource($contact->load(['company', 'owner']));
    }

    public function destroy(Contact $contact): Response
    {
        Gate::authorize('delete', $contact);

        $contact->delete();

        return response()->noContent();
    }
}
