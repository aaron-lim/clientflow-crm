<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Modules\CannotDisableCoreModule;
use App\Support\Modules\ModuleManager;
use App\Support\Modules\UnknownModule;
use Illuminate\Http\JsonResponse;

class ModuleController extends Controller
{
    public function __construct(private readonly ModuleManager $modules) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => $this->modules->all(),
        ]);
    }

    public function install(string $moduleKey): JsonResponse
    {
        try {
            $this->modules->install($moduleKey);

            return $this->moduleResponse($moduleKey, 'installed');
        } catch (UnknownModule $exception) {
            return $this->unknownModuleResponse($exception);
        }
    }

    public function enable(string $moduleKey): JsonResponse
    {
        try {
            $this->modules->enable($moduleKey);

            return $this->moduleResponse($moduleKey, 'enabled');
        } catch (UnknownModule $exception) {
            return $this->unknownModuleResponse($exception);
        }
    }

    public function disable(string $moduleKey): JsonResponse
    {
        try {
            $this->modules->disable($moduleKey);

            return $this->moduleResponse($moduleKey, 'disabled');
        } catch (CannotDisableCoreModule $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        } catch (UnknownModule $exception) {
            return $this->unknownModuleResponse($exception);
        }
    }

    private function moduleResponse(string $moduleKey, string $action): JsonResponse
    {
        return response()->json([
            'message' => "Module [{$moduleKey}] {$action}.",
            'data' => $this->modules->findWithState($moduleKey),
        ]);
    }

    private function unknownModuleResponse(UnknownModule $exception): JsonResponse
    {
        return response()->json([
            'message' => $exception->getMessage(),
        ], 404);
    }
}
