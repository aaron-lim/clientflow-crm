<?php

namespace App\Modules\Crm\Controllers;

use App\Domain\Crm\Services\CrmDashboardSummary;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Modules\Crm\Resources\DashboardResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function __invoke(Request $request, CrmDashboardSummary $summary): JsonResource
    {
        Gate::authorize('viewAny', Company::class);

        return new DashboardResource($summary->get());
    }
}
