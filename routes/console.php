<?php

use Illuminate\Support\Facades\Schedule;

/*
| Scheduler (run by the "scheduler" Docker service: php artisan schedule:work).
*/

// B7: send the outbox every minute (does nothing when INTEGRATION_ENABLED=false).
Schedule::command('integration:process-outbox')->everyMinute()->withoutOverlapping();

// B7 / A6: pull master-data copies every 15 minutes (Phase 2).
Schedule::command('integration:sync-masterdata')->everyFifteenMinutes()->withoutOverlapping();
