<?php

use Illuminate\Support\Facades\Schedule;

/*
| Scheduler (pinapatakbo ng "scheduler" service sa Docker: php artisan schedule:work).
*/

// B7: ipadala ang outbox bawat minuto (walang ginagawa kapag INTEGRATION_ENABLED=false).
Schedule::command('integration:process-outbox')->everyMinute()->withoutOverlapping();

// B7 / A6: kunin ang mga kopya bawat 15 minuto (Yugto 2).
Schedule::command('integration:sync-masterdata')->everyFifteenMinutes()->withoutOverlapping();
