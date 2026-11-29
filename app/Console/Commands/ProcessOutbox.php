<?php

namespace App\Console\Commands;

use App\Models\IntegrationOutbox;
use App\Models\LowStockAlert;
use App\Services\Integration\IntegrationClient;
use Illuminate\Console\Command;

/**
 * php artisan integration:process-outbox  (B7)
 * Sends pending rows when INTEGRATION_ENABLED=true. Scheduled everyMinute().
 *
 * Retry rule: on failure → attempts + 1 and next_attempt_at = now + 1, 2, 4, 8 minutes.
 * After 5 attempts → failed. A 422 response fails immediately (bad data will not fix itself).
 */
class ProcessOutbox extends Command
{
    protected $signature = 'integration:process-outbox {--limit=50}';

    protected $description = 'Send pending integration_outbox rows';

    public function handle(IntegrationClient $client): int
    {
        if (! config('integration.enabled')) {
            $this->info('INTEGRATION_ENABLED=false: nothing sent (rows stay pending).');

            return self::SUCCESS;
        }

        $rows = IntegrationOutbox::where('status', 'pending')
            ->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))
            ->orderBy('id')
            ->limit((int) $this->option('limit'))
            ->get();

        $max = (int) config('integration.max_attempts', 5);

        foreach ($rows as $row) {
            try {
                $response = $client->send($row->target_system, $row->method, $row->endpoint, $row->payload, $row->reference_number);
                $status = $response->status();
                $error = $response->successful() ? null : "HTTP {$status}: ".substr($response->body(), 0, 1000);
            } catch (\Throwable $e) {
                $response = null;
                $status = null;
                $error = $e->getMessage();
            }

            $attempts = $row->attempts + 1;

            if ($response && $response->successful()) {
                $row->update(['status' => 'sent', 'attempts' => $attempts, 'sent_at' => now(), 'last_error' => null, 'next_attempt_at' => null]);
                $this->afterSent($row, $response->json() ?? []);
                $this->line("sent   #{$row->id} {$row->target_system} {$row->endpoint} {$row->reference_number}");
            } elseif ($status === 422 || $attempts >= $max) {
                $row->update(['status' => 'failed', 'attempts' => $attempts, 'last_error' => $error, 'next_attempt_at' => null]);
                $this->warn("failed #{$row->id} {$error}");
            } else {
                $delay = 2 ** ($attempts - 1); // 1, 2, 4, 8 minutes
                $row->update(['attempts' => $attempts, 'last_error' => $error, 'next_attempt_at' => now()->addMinutes($delay)]);
                $this->warn("retry  #{$row->id} in {$delay} min: {$error}");
            }
        }

        $this->info("Done: {$rows->count()} row(s) processed.");

        return self::SUCCESS;
    }

    /** F4: when PROC accepts a purchase request (2xx), store its pr_number on the alert. */
    private function afterSent(IntegrationOutbox $row, array $body): void
    {
        if ($row->target_system === 'PROC' && $row->endpoint === '/purchase-requests') {
            $pr = data_get($body, 'data.pr_number');
            if ($pr) {
                LowStockAlert::where('alert_number', $row->reference_number)->update(['pr_number' => $pr]);
            }
        }
    }
}
