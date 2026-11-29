<?php

/*
| Integration settings (Bahagi B6 / B7).
| Lahat ng value ay galing sa .env. Hal. config('integration.systems.PROC.url')
*/

return [
    // Ang code ng system na ito: CRM, PROC, INV o HR.
    'system_code' => env('SYSTEM_CODE', 'INV'),

    // false sa Yugto 1: walang ipapadala ang outbox, mananatiling pending.
    'enabled' => filter_var(env('INTEGRATION_ENABLED', false), FILTER_VALIDATE_BOOL),

    // Sariling key: ito ang hinihingi natin sa X-API-KEY ng papasok na request.
    'api_key' => env('INTEGRATION_API_KEY'),

    'version' => 'v1',

    // Ang ibang system: base URL (may /api/integration/v1 na) at ang key nila.
    'systems' => [
        'CRM' => ['url' => env('CRM_API_URL'), 'key' => env('CRM_API_KEY')],
        'PROC' => ['url' => env('PROC_API_URL'), 'key' => env('PROC_API_KEY')],
        'INV' => ['url' => env('INV_API_URL'), 'key' => env('INV_API_KEY')],
        'HR' => ['url' => env('HR_API_URL'), 'key' => env('HR_API_KEY')],
    ],

    // Retry rule (B7): 1, 2, 4, 8 minuto; failed pagdating ng 5 attempts.
    'max_attempts' => 5,
    'timeout' => 10,
];
