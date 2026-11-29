<?php

namespace App\Http\Middleware;

use App\Models\IntegrationLog;
use App\Support\IntegrationResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sinusuri ang X-API-KEY laban sa config('integration.api_key') gamit ang hash_equals() (B5).
 * Isinusulat din sa integration_logs ang bawat papasok na request (direction = in).
 */
class VerifyIntegrationKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $started = microtime(true);
        $expected = (string) config('integration.api_key');
        $given = (string) $request->header('X-API-KEY', '');

        if ($expected === '' || $given === '' || ! hash_equals($expected, $given)) {
            $response = IntegrationResponse::error('Invalid or missing API key', [], 401);
        } else {
            $response = $next($request);
        }

        $this->log($request, $response, $started);

        return $response;
    }

    private function log(Request $request, Response $response, float $started): void
    {
        try {
            $source = $request->input('source_system');

            IntegrationLog::create([
                'direction' => 'in',
                'system' => is_string($source) && $source !== '' ? strtoupper(substr($source, 0, 10)) : 'UNKNOWN',
                'method' => $request->method(),
                'url' => substr($request->fullUrl(), 0, 500),
                'reference_number' => is_string($request->input('reference_number')) ? $request->input('reference_number') : null,
                'request_body' => $request->isMethod('GET') ? null : $request->all(),
                'status_code' => $response->getStatusCode(),
                'response_body' => json_decode((string) $response->getContent(), true),
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            ]);
        } catch (\Throwable $e) {
            report($e); // huwag hayaang masira ang sagot dahil lang sa log
        }
    }
}
