<?php

namespace Tests\Feature\Italy;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SdiWebhookHmacTest extends TestCase
{
    use RefreshDatabase;

    protected function makeOwnerUser(): array
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $user = User::factory()->for($account)->for($team)->create();

        app(SyncAccountRoles::class)($account, $team);
        /** @var PermissionRegistrar $registrar */
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        $user->assignRole('owner');
        $registrar->setPermissionsTeamId(null);

        Sanctum::actingAs($user);
        return [$account, $team, $user];
    }

    public function test_webhook_rejects_invalid_signature_when_secret_set(): void
    {
        [$account, $team, $user] = $this->makeOwnerUser();
        $invoice = Invoice::factory()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'status' => 'sent',
            'sequence_number' => 1,
            'currency' => 'EUR',
            'total_ttc' => 100,
        ]);

        Config::set('italy.sdi.webhook_secret', 'topsecret');
        Config::set('italy.sdi.signature_header', 'X-SDI-Signature');

        $payload = json_encode(['identificativo_sdi' => 'ABC', 'status' => 'ack']);
        $res = $this->withHeaders(['X-SDI-Signature' => 'sha256=invalid'])->postJson('/api/v1/it/fpa/webhooks/sdi', json_decode($payload, true));
        $res->assertStatus(400);

        // Now send with valid signature
        $sig = 'sha256=' . hash_hmac('sha256', $payload, 'topsecret');
        $res2 = $this->withHeaders(['X-SDI-Signature' => $sig])->postJson('/api/v1/it/fpa/webhooks/sdi', json_decode($payload, true));
        $res2->assertOk();
    }
}

