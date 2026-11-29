<?php

namespace App\Http\Controllers\Integration;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    /** GET /api/integration/v1/health (no API key required) */
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'system' => config('integration.system_code'),
            'version' => config('integration.version'),
            'time' => now()->toIso8601String(),
        ]);
    }
}
