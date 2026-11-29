<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\IntegrationLog;
use App\Models\IntegrationOutbox;
use App\Services\Integration\IntegrationClient;
use App\Support\IntegrationResponse;
use Illuminate\Http\Request;

/** Integrations page (Settings, Admin lang) – A4. */
class IntegrationAdminController extends Controller
{
    /** Health ng bawat system (green/red). */
    public function health(IntegrationClient $client)
    {
        $result = [];
        foreach (array_keys(config('integration.systems')) as $system) {
            if ($system === config('integration.system_code')) {
                $result[] = ['system' => $system, 'ok' => true, 'message' => 'Ito ang system na ito', 'configured' => true];

                continue;
            }
            $configured = (bool) config("integration.systems.{$system}.url");
            if (! $configured) {
                $result[] = ['system' => $system, 'ok' => false, 'message' => "Walang {$system}_API_URL", 'configured' => false];

                continue;
            }
            try {
                $r = $client->send($system, 'GET', '/health', [], null, 3);
                $result[] = ['system' => $system, 'ok' => $r->successful() && $r->json('success') === true,
                    'message' => 'HTTP '.$r->status(), 'configured' => true];
            } catch (\Throwable $e) {
                $result[] = ['system' => $system, 'ok' => false, 'message' => $e->getMessage(), 'configured' => true];
            }
        }

        return IntegrationResponse::ok([
            'integration_enabled' => (bool) config('integration.enabled'),
            'systems' => $result,
        ]);
    }

    /** Outbox, may filter na status. */
    public function outbox(Request $request)
    {
        $q = IntegrationOutbox::latest('id');
        if ($status = $request->query('status')) {
            $q->where('status', $status);
        }

        return IntegrationResponse::ok($q->limit(200)->get()->map(fn (IntegrationOutbox $o) => [
            'id' => $o->id,
            'target_system' => $o->target_system,
            'method' => $o->method,
            'endpoint' => $o->endpoint,
            'reference_number' => $o->reference_number,
            'status' => $o->status,
            'attempts' => $o->attempts,
            'last_error' => $o->last_error,
            'next_attempt_at' => IntegrationResponse::date($o->next_attempt_at),
            'sent_at' => IntegrationResponse::date($o->sent_at),
            'created_at' => IntegrationResponse::date($o->created_at),
            'payload' => $o->payload,
        ]));
    }

    /** "Retry" button: ibinabalik ang failed sa pending. */
    public function retry(int $id)
    {
        $row = IntegrationOutbox::findOrFail($id);
        $row->update(['status' => 'pending', 'attempts' => 0, 'next_attempt_at' => null, 'last_error' => null]);

        return IntegrationResponse::ok(['id' => $row->id, 'status' => $row->status], 'Ibinalik sa pending');
    }

    /** Ang huling 100 na integration logs. */
    public function logs()
    {
        return IntegrationResponse::ok(IntegrationLog::latest('id')->limit(100)->get()->map(fn (IntegrationLog $l) => [
            'id' => $l->id,
            'direction' => $l->direction,
            'system' => $l->system,
            'method' => $l->method,
            'url' => $l->url,
            'reference_number' => $l->reference_number,
            'status_code' => $l->status_code,
            'duration_ms' => $l->duration_ms,
            'error' => $l->error,
            'created_at' => IntegrationResponse::date($l->created_at),
        ]));
    }
}
