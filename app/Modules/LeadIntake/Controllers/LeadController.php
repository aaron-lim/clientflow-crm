<?php

namespace App\Modules\LeadIntake\Controllers;

use App\Domain\Crm\Actions\ImportLead;
use App\Http\Controllers\Controller;
use App\Modules\LeadIntake\Requests\StoreLeadRequest;
use App\Modules\LeadIntake\Resources\LeadImportResource;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class LeadController extends Controller
{
    public function store(StoreLeadRequest $request, ImportLead $importLead): JsonResponse
    {
        $result = $importLead->handle($request->validated(), $request->user());

        return response()->json([
            'message' => 'Lead imported successfully.',
            'data' => (new LeadImportResource($result))->resolve($request),
        ], Response::HTTP_CREATED);
    }
}
