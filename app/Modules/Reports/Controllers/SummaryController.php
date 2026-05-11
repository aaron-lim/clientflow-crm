<?php

namespace App\Modules\Reports\Controllers;

use App\Domain\Crm\Services\CrmReportSummary;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class SummaryController extends Controller
{
    public function __invoke(CrmReportSummary $summary): JsonResponse
    {
        return response()->json([
            'data' => $summary->get(),
        ]);
    }
}
