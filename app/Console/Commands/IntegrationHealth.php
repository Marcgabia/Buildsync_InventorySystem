<?php

namespace App\Console\Commands;

use App\Services\Integration\IntegrationClient;
use Illuminate\Console\Command;

/**
 * php artisan integration:health
 * Checks that the other systems are reachable (GET /health) and that their API key works
 * (GET on a key-protected endpoint). Use at the start of Phase 2.
 */
class IntegrationHealth extends Command
{
    protected $signature = 'integration:health';

    protected $description = 'Check connectivity and API keys for CRM, PROC and HR';

    /** One key-protected endpoint per system, used to verify the key. */
    private const KEY_CHECK = [
        'CRM' => null,                 // CRM exposes no list endpoint for INV; health only
        'PROC' => '/suppliers',
        'HR' => '/employees',
    ];

    public function handle(IntegrationClient $client): int
    {
        $this->line('SYSTEM_CODE='.config('integration.system_code').'  INTEGRATION_ENABLED='.(config('integration.enabled') ? 'true' : 'false'));

        $rows = [];
        foreach (self::KEY_CHECK as $system => $endpoint) {
            $url = config("integration.systems.{$system}.url");
            if (! $url) {
                $rows[] = [$system, '—', 'no URL', '—'];

                continue;
            }

            $health = $this->check(fn () => $client->send($system, 'GET', '/health', [], null, 5), fn ($r) => $r->successful() && $r->json('success') === true);
            $key = $endpoint
                ? (config("integration.systems.{$system}.key")
                    ? $this->check(fn () => $client->send($system, 'GET', $endpoint, ['per_page' => 1], null, 5), fn ($r) => $r->successful())
                    : 'no key')
                : 'n/a';

            $rows[] = [$system, $url, $health, $key];
        }

        $this->table(['System', 'URL', 'Health', 'API key'], $rows);

        return self::SUCCESS;
    }

    private function check(callable $call, callable $ok): string
    {
        try {
            $r = $call();

            return $ok($r) ? 'OK' : 'HTTP '.$r->status();
        } catch (\Throwable $e) {
            return 'ERROR: '.substr($e->getMessage(), 0, 60);
        }
    }
}
