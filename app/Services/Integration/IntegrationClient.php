<?php

namespace App\Services\Integration;

use App\Models\IntegrationLog;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Calls other systems (B7). Every call is written to integration_logs (direction = out).
 *
 *   $client->send('PROC', 'POST', '/purchase-requests', [...], 'LSA-20261126-0001');
 */
class IntegrationClient
{
    /**
     * @throws RuntimeException when the system has no URL configured
     * @throws ConnectionException when the system is unreachable (down / timeout)
     */
    public function send(string $system, string $method, string $endpoint, array $payload = [], ?string $referenceNumber = null, ?int $timeout = null): Response
    {
        $cfg = config("integration.systems.{$system}");
        if (empty($cfg['url'])) {
            throw new RuntimeException("{$system}_API_URL is not set in .env");
        }

        $url = rtrim($cfg['url'], '/').'/'.ltrim($endpoint, '/');
        $method = strtoupper($method);
        $started = microtime(true);

        $log = [
            'direction' => 'out',
            'system' => $system,
            'method' => $method,
            'url' => substr($url, 0, 500),
            'reference_number' => $referenceNumber,
            'request_body' => $method === 'GET' ? null : $payload,
        ];

        try {
            $response = Http::withHeaders(['X-API-KEY' => (string) ($cfg['key'] ?? '')])
                ->acceptJson()
                ->timeout($timeout ?? config('integration.timeout', 10))
                ->send($method, $url, $method === 'GET' ? ['query' => $payload] : ['json' => $payload]);
        } catch (ConnectionException $e) {
            $this->writeLog($log + ['error' => $e->getMessage()], $started);
            throw $e;
        }

        $this->writeLog($log + [
            'status_code' => $response->status(),
            'response_body' => $response->json() ?? ['raw' => substr($response->body(), 0, 2000)],
            'error' => $response->successful() ? null : 'HTTP '.$response->status(),
        ], $started);

        return $response;
    }

    /**
     * Fetches EVERY page of a list endpoint (B5 format: data.items + data.meta.last_page).
     *
     * @return array<int, array>
     */
    public function getAll(string $system, string $endpoint, array $query = []): array
    {
        $items = [];
        $page = 1;
        do {
            $response = $this->send($system, 'GET', $endpoint, $query + ['page' => $page, 'per_page' => 100]);
            $response->throw();
            $items = array_merge($items, $response->json('data.items') ?? []);
            $last = (int) ($response->json('data.meta.last_page') ?? 1);
            $page++;
        } while ($page <= $last);

        return $items;
    }

    private function writeLog(array $data, float $started): void
    {
        try {
            IntegrationLog::create($data + ['duration_ms' => (int) round((microtime(true) - $started) * 1000)]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
