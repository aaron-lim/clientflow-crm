<?php

namespace App\Support\Modules;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleEnabled
{
    public function __construct(private readonly ModuleManager $modules) {}

    public function handle(Request $request, Closure $next, string $moduleKey): Response
    {
        if (! $this->modules->isEnabled($moduleKey)) {
            return response()->json([
                'message' => "The [{$moduleKey}] module is disabled.",
                'error' => [
                    'code' => 'module_disabled',
                    'module_key' => $moduleKey,
                ],
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
