<?php

namespace Tests\Feature\Italy;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SdiWebhookReplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_replay_is_rejected_with_409(): void
    {
        config()->set('italy.sdi.webhook_secret', 'topsecret');
        config()->set('webhooks.replay_ttl_seconds', 600);
        $payload = json_encode(['identificativo_sdi' => 'ID123', 'status' => 'ack'], JSON_THROW_ON_ERROR);
        $sig = 'sha256=' . hash_hmac('sha256', $payload, 'topsecret');

        $first = $this->withHeaders(['X-SDI-Signature' => $sig])->postJson('/api/v1/it/fpa/webhooks/sdi', json_decode($payload, true));
        $first->assertOk();

        $second = $this->withHeaders(['X-SDI-Signature' => $sig])->postJson('/api/v1/it/fpa/webhooks/sdi', json_decode($payload, true));
        $second->assertStatus(409);
    }
}

