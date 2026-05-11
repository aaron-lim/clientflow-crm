<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Modules\NavigationBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NavigationController extends Controller
{
    public function __invoke(Request $request, NavigationBuilder $navigation): JsonResponse
    {
        return response()->json([
            'data' => $navigation->build($request->user()),
        ]);
    }
}
