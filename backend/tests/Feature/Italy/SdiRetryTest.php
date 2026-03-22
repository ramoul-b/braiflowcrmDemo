<?php

namespace Tests\Feature\Italy;

use App\Models\SdiMessage;
use App\Services\Italy\SdiRetryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SdiRetryTest extends TestCase
{
    use RefreshDatabase;

    public function test_retry_increments_attempts_with_backoff(): void
    {
        $msg = SdiMessage::query()->create([
            'account_id' => \App\Models\Account::factory()->create()->id,
            'invoice_id' => \App\Models\Invoice::factory()->create()->id,
            'status' => 'failed',
            'attempts' => 0,
        ]);

        $service = app(SdiRetryService::class);
        $count = $service->processPending(maxAttempts: 3, intervalMinutes: 0);
        $this->assertEquals(1, $count);
        $msg->refresh();
        $this->assertEquals(1, (int) $msg->attempts);
        $this->assertNotNull($msg->last_attempt_at);
    }

    public function test_retry_uses_config_defaults(): void
    {
        config()->set('italy.sdi.retry.max_attempts', 2);
        config()->set('italy.sdi.retry.base_interval_minutes', 0);
        $msg = SdiMessage::query()->create([
            'account_id' => \App\Models\Account::factory()->create()->id,
            'invoice_id' => \App\Models\Invoice::factory()->create()->id,
            'status' => 'failed',
            'attempts' => 0,
        ]);
        $service = app(SdiRetryService::class);
        $count = $service->processPending();
        $this->assertEquals(1, $count);
        $msg->refresh();
        $this->assertEquals(1, (int) $msg->attempts);
    }
}
