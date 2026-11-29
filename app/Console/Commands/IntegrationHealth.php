<?php

namespace App\Console\Commands;

use App\Services\Integration\IntegrationClient;
use Illuminate\Console\Command;

/**
 * php artisan integration:health
 * Sinusuri kung naaabot ang ibang system (GET /health) at kung tama ang API key nila
 * (GET sa isang endpoint na may key). Gamitin sa simula ng Yugto 2.
 */
class IntegrationHealth extends Command
{
    protected $signature = 'integration:health';

    protected $description = 'Suriin ang koneksyon at API key ng CRM, PROC at HR';

    /** Isang endpoint na may key ang bawat system, para masubukan ang key. */
    private const KEY_CHECK = [
        'CRM' => null,                 // walang GET na listahan ang CRM para sa INV; health lang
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
                $rows[] = [$system, '—', 'walang URL', '—'];

                continue;
            }

            $health = $this->check(fn () => $client->send($system, 'GET', '/health', [], null, 5), fn ($r) => $r->successful() && $r->json('success') === true);
            $key = $endpoint
                ? (config("integration.systems.{$system}.key")
                    ? $this->check(fn () => $client->send($system, 'GET', $endpoint, ['per_page' => 1], null, 5), fn ($r) => $r->successful())
                    : 'walang key')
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
