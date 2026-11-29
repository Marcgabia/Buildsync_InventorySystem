<?php

/*
| Integration settings (team standard B6 / B7).
| All values come from .env, e.g. config('integration.systems.PROC.url')
*/

return [
    // Code of this system: CRM, PROC, INV or HR.
    'system_code' => env('SYSTEM_CODE', 'INV'),

    // false during Phase 1: the outbox sends nothing and rows stay pending.
    'enabled' => filter_var(env('INTEGRATION_ENABLED', false), FILTER_VALIDATE_BOOL),

    // Our own key: required in the X-API-KEY header of incoming requests.
    'api_key' => env('INTEGRATION_API_KEY'),

    'version' => 'v1',

    // Other systems: base URL (already ending in /api/integration/v1) and their key.
    'systems' => [
        'CRM' => ['url' => env('CRM_API_URL'), 'key' => env('CRM_API_KEY')],
        'PROC' => ['url' => env('PROC_API_URL'), 'key' => env('PROC_API_KEY')],
        'INV' => ['url' => env('INV_API_URL'), 'key' => env('INV_API_KEY')],
        'HR' => ['url' => env('HR_API_URL'), 'key' => env('HR_API_KEY')],
    ],

    // Retry rule (B7): wait 1, 2, 4, 8 minutes; mark failed after 5 attempts.
    'max_attempts' => 5,
    'timeout' => 10,
];
