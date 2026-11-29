<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

/**
 * Standard response format (B5):
 *   ok:    {"success": true,  "message": "...", "data": ...}
 *   error: {"success": false, "message": "...", "errors": {...}}
 */
class IntegrationResponse
{
    public static function ok(mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    public static function error(string $message, array $errors = [], int $status = 422): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => (object) $errors,
        ], $status);
    }

    /**
     * List: "data": {"items": [...], "meta": {"current_page":1,"last_page":1,"total":9}}
     */
    public static function paginated(LengthAwarePaginator $page, callable $transform, string $message = 'OK'): JsonResponse
    {
        return self::ok([
            'items' => collect($page->items())->map($transform)->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ], $message);
    }

    /** Date as ISO 8601 with +08:00 offset (B5). */
    public static function date($value): ?string
    {
        return $value
            ? Carbon::parse($value)->setTimezone(config('app.timezone'))->toIso8601String()
            : null;
    }
}
