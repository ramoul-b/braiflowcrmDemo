<?php

namespace Tests\Feature\Integrations;

use App\Models\Account;
use App\Models\Activity;
use App\Models\ChatLeadIngest;
use App\Models\Company;
use App\Models\Lead;
use App\Models\Team;
use App\Models\User;
use App\Models\Webhook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatLeadIngestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_chat_payload_creates_company_lead_and_activity(): void
    {
        [$account, $team, $user, $webhook] = $this->seedContext();

        $payload = [
            'conversation_id' => 'conv_001',
            'source' => 'website_chat',
            'contact' => [
                'name' => 'Mario Rossi',
                'email' => 'mario.rossi@example.com',
                'phone' => '+39000000000',
            ],
            'company' => [
                'name' => 'Electric Yacht Service SRLS',
                'website' => 'https://electric-yacht-service.it',
            ],
            'lead' => [
                'intent' => 'quote_request',
                'budget' => 25000,
                'timeline' => '30_days',
                'score' => 78,
                'summary' => 'Request for electrical installation on yacht.',
                'currency' => 'EUR',
            ],
            'messages' => [
                ['role' => 'user', 'text' => 'Need a quote for electrical refit'],
                ['role' => 'assistant', 'text' => 'Can you share timeline and budget?'],
            ],
        ];

        $response = $this->postSigned($webhook, $payload, 'chat:conv_001');

        $response->assertOk()
            ->assertJsonPath('data.idempotent', false)
            ->assertJsonPath('data.lead_id', fn ($value) => is_string($value) && $value !== '')
            ->assertJsonPath('data.company_id', fn ($value) => is_string($value) && $value !== '')
            ->assertJsonPath('data.activity_id', fn ($value) => is_string($value) && $value !== '');

        $this->assertDatabaseHas('companies', [
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'name' => 'Electric Yacht Service SRLS',
            'domain' => 'electric-yacht-service.it',
        ]);

        $this->assertDatabaseHas('leads', [
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'name' => 'Mario Rossi',
            'source' => 'website_chat',
            'score' => 78,
            'currency' => 'EUR',
        ]);

        $this->assertDatabaseHas('activities', [
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'type' => 'task',
            'related_type' => Lead::class,
        ]);

        $this->assertDatabaseHas('chat_lead_ingests', [
            'account_id' => $account->id,
            'webhook_id' => $webhook->id,
            'conversation_id' => 'conv_001',
            'idempotency_key' => 'chat:conv_001',
            'status' => 'processed',
        ]);
    }

    public function test_idempotency_reuses_same_entities(): void
    {
        [$account, $team, $user, $webhook] = $this->seedContext();

        $payload = [
            'conversation_id' => 'conv_002',
            'source' => 'website_chat',
            'contact' => [
                'name' => 'Lead Duplicate',
                'email' => 'dup@example.com',
            ],
            'company' => [
                'name' => 'Dup Company',
                'website' => 'https://dup-company.test',
            ],
        ];

        $first = $this->postSigned($webhook, $payload, 'chat:conv_002');
        $first->assertOk()->assertJsonPath('data.idempotent', false);

        $second = $this->postSigned($webhook, $payload, 'chat:conv_002');
        $second->assertOk()->assertJsonPath('data.idempotent', true);

        $this->assertSame(1, Company::query()->where('account_id', $account->id)->count());
        $this->assertSame(1, Lead::query()->where('account_id', $account->id)->count());
        $this->assertSame(1, Activity::query()->where('account_id', $account->id)->count());
        $this->assertSame(1, ChatLeadIngest::query()->where('account_id', $account->id)->count());
    }

    public function test_invalid_signature_is_rejected(): void
    {
        [$account, $team, $user, $webhook] = $this->seedContext();

        $payload = [
            'conversation_id' => 'conv_003',
            'source' => 'website_chat',
        ];

        $response = $this->withHeaders([
            'X-Signature' => 'sha256=invalid',
        ])->postJson('/api/v1/public/integrations/chat/leads/'.$webhook->id, $payload);

        $response->assertStatus(400);
        $this->assertDatabaseCount('chat_lead_ingests', 0);
        $this->assertDatabaseCount('leads', 0);
    }

    public function test_event_not_allowed_for_webhook_is_rejected(): void
    {
        [$account, $team, $user, $webhook] = $this->seedContext();

        $webhook->events_json = ['chat.other.event'];
        $webhook->save();

        $payload = [
            'event' => 'chat.lead.capture',
            'conversation_id' => 'conv_004',
            'source' => 'website_chat',
        ];

        $response = $this->postSigned($webhook, $payload, 'chat:conv_004');
        $response->assertStatus(422);
        $this->assertDatabaseCount('chat_lead_ingests', 0);
        $this->assertDatabaseCount('leads', 0);
    }

    /**
     * @return array{Account,Team,User,Webhook}
     */
    private function seedContext(): array
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $user = User::factory()->for($account)->for($team)->create();
        $webhook = Webhook::query()->create([
            'account_id' => $account->id,
            'url' => 'https://example.com/incoming/chat',
            'secret' => 'topsecretchat',
            'headers_json' => [],
            'events_json' => ['chat.lead.capture'],
            'ip_allowlist_json' => [],
            'active' => true,
        ]);

        return [$account, $team, $user, $webhook];
    }

    /**
     * @param  array<string,mixed>  $payload
     */
    private function postSigned(Webhook $webhook, array $payload, string $idempotencyKey): \Illuminate\Testing\TestResponse
    {
        $body = json_encode($payload);
        $signature = 'sha256='.hash_hmac('sha256', (string) $body, (string) $webhook->secret);

        return $this->withHeaders([
            'X-Signature' => $signature,
            'Idempotency-Key' => $idempotencyKey,
        ])->postJson('/api/v1/public/integrations/chat/leads/'.$webhook->id, $payload);
    }
}
