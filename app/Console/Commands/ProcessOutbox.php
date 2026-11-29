<?php

namespace App\Console\Commands;

use App\Models\IntegrationOutbox;
use App\Models\LowStockAlert;
use App\Services\Integration\IntegrationClient;
use Illuminate\Console\Command;

/**
 * php artisan integration:process-outbox  (B7)
 * Ipinapadala ang pending rows kapag INTEGRATION_ENABLED=true. Naka-schedule everyMinute().
 *
 * Retry rule: kapag nag-fail → attempts + 1, next_attempt_at = 1, 2, 4, 8 minuto.
 * Pagdating ng 5 attempts → failed. Kapag 422 → failed agad (mali ang data, hindi aayos kahit ulitin).
 */
class ProcessOutbox extends Command
{
    protected $signature = 'integration:process-outbox {--limit=50}';

    protected $description = 'Ipadala ang pending na integration_outbox rows';

    public function handle(IntegrationClient $client): int
    {
        if (! config('integration.enabled')) {
            $this->info('INTEGRATION_ENABLED=false: walang ipapadala (mananatiling pending).');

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
                $delay = 2 ** ($attempts - 1); // 1, 2, 4, 8 minuto
                $row->update(['attempts' => $attempts, 'last_error' => $error, 'next_attempt_at' => now()->addMinutes($delay)]);
                $this->warn("retry  #{$row->id} sa loob ng {$delay} min: {$error}");
            }
        }

        $this->info("Tapos: {$rows->count()} row(s) na-proseso.");

        return self::SUCCESS;
    }

    /** F4: kapag 2xx ang sagot ng PROC sa purchase request, i-save ang pr_number sa alert. */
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
