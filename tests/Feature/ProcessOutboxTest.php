<?php

namespace Tests\Feature;

use App\Models\IntegrationLog;
use App\Models\IntegrationOutbox;
use App\Models\LowStockAlert;
use App\Services\Integration\Outbox;
use Illuminate\Support\Facades\Http;

class ProcessOutboxTest extends IntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['integration.enabled' => true]);
    }

    private function pushPr(string $ref = 'LSA-20261126-0001'): IntegrationOutbox
    {
        return Outbox::push('PROC', 'POST', '/purchase-requests', ['source_system' => 'INV', 'reference_number' => $ref], $ref);
    }

    public function test_2xx_marks_sent_and_saves_pr_number(): void
    {
        LowStockAlert::create([
            'alert_number' => 'LSA-20261126-0001', 'sku' => 'SKU-0001', 'warehouse_code' => 'WH-001',
            'branch_code' => 'BR-001', 'quantity_at_alert' => 9, 'reorder_level' => 10, 'status' => 'Open',
        ]);
        $row = $this->pushPr();

        Http::fake(['proc.test/*' => Http::response(['success' => true, 'data' => ['pr_number' => 'PR-20261126-0003', 'status' => 'Pending']], 201)]);

        $this->artisan('integration:process-outbox')->assertSuccessful();

        $row->refresh();
        $this->assertSame('sent', $row->status);
        $this->assertSame(1, $row->attempts);
        $this->assertNotNull($row->sent_at);
        $this->assertSame('PR-20261126-0003', LowStockAlert::first()->pr_number);

        Http::assertSent(fn ($req) => $req->url() === 'http://proc.test/api/integration/v1/purchase-requests'
            && $req->hasHeader('X-API-KEY', 'proc-key')
            && $req['reference_number'] === 'LSA-20261126-0001');
        $this->assertDatabaseHas('integration_logs', ['direction' => 'out', 'system' => 'PROC', 'status_code' => 201]);
    }

    public function test_500_schedules_retry_with_backoff_then_fails_after_5(): void
    {
        $row = $this->pushPr();
        Http::fake(['proc.test/*' => Http::response(['success' => false], 500)]);

        $this->artisan('integration:process-outbox');
        $row->refresh();
        $this->assertSame(['pending', 1], [$row->status, $row->attempts]);
        $this->assertEqualsWithDelta(now()->addMinute()->timestamp, $row->next_attempt_at->timestamp, 5);

        // Not due yet: must not be sent.
        $this->artisan('integration:process-outbox');
        $this->assertSame(1, $row->fresh()->attempts);

        // Backoff of 1, 2, 4, 8 minutes; the 5th attempt marks it failed.
        foreach ([2 => 2, 3 => 4, 4 => 8] as $attempt => $minutes) {
            $this->travelTo($row->fresh()->next_attempt_at);
            $this->artisan('integration:process-outbox');
            $row->refresh();
            $this->assertSame($attempt, $row->attempts);
            $this->assertEqualsWithDelta(now()->addMinutes($minutes)->timestamp, $row->next_attempt_at->timestamp, 5);
        }
        $this->travelTo($row->fresh()->next_attempt_at);
        $this->artisan('integration:process-outbox');
        $row->refresh();
        $this->assertSame(['failed', 5], [$row->status, $row->attempts]);
    }

    public function test_422_fails_immediately(): void
    {
        $row = $this->pushPr();
        Http::fake(['proc.test/*' => Http::response(['success' => false, 'message' => 'Unknown sku'], 422)]);

        $this->artisan('integration:process-outbox');

        $row->refresh();
        $this->assertSame(['failed', 1], [$row->status, $row->attempts]);
        $this->assertStringContainsString('422', $row->last_error);
    }

    public function test_connection_error_is_retried(): void
    {
        $row = $this->pushPr();
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('Connection refused'));

        $this->artisan('integration:process-outbox');

        $row->refresh();
        $this->assertSame(['pending', 1], [$row->status, $row->attempts]);
        $this->assertStringContainsString('Connection refused', $row->last_error);
        $this->assertSame(1, IntegrationLog::where('direction', 'out')->count());
    }

    public function test_outbox_push_has_no_duplicates(): void
    {
        $this->pushPr();
        $this->pushPr();
        $this->assertSame(1, IntegrationOutbox::count());
    }
}
