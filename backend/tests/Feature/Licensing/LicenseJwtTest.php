<?php

namespace Tests\Feature\Licensing;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class LicenseJwtTest extends TestCase
{
    use RefreshDatabase;

    private function makeOwner(): array
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $actor = User::factory()->for($account)->for($team)->create();
        app(SyncAccountRoles::class)($account, $team);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        $actor->assignRole('owner');
        $registrar->setPermissionsTeamId(null);
        Sanctum::actingAs($actor);
        return [$account, $team, $actor];
    }

    private function b64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function sign(string $secret, string $headerB64, string $payloadB64): string
    {
        return $this->b64url(hash_hmac('sha256', $headerB64.'.'.$payloadB64, $secret, true));
    }

    private function makeToken(array $claims, string $secret): string
    {
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $h = $this->b64url(json_encode($header));
        $p = $this->b64url(json_encode($claims));
        $s = $this->sign($secret, $h, $p);
        return $h.'.'.$p.'.'.$s;
    }

    public function test_activate_valid_token(): void
    {
        Config::set('license.secret', 'testsecret');
        [$account, $team, $actor] = $this->makeOwner();

        $claims = [
            'sub' => 'ACME-INC',
            'plan' => 'pro',
            'exp' => time() + 3600,
        ];
        $token = $this->makeToken($claims, 'testsecret');
        $res = $this->postJson('/api/v1/license/activate', ['token' => $token]);
        $res->assertOk()->assertJsonPath('data.active', true);
    }

    public function test_expired_token_is_inactive(): void
    {
        Config::set('license.secret', 'testsecret');
        Config::set('license.leeway', 60);
        [$account, $team, $actor] = $this->makeOwner();

        $claims = [ 'exp' => time() - 3600 ];
        $token = $this->makeToken($claims, 'testsecret');
        $res = $this->postJson('/api/v1/license/activate', ['token' => $token]);
        $res->assertStatus(422)->assertJsonPath('data.active', false);
    }

    public function test_nbf_in_future_beyond_leeway_is_inactive(): void
    {
        Config::set('license.secret', 'testsecret');
        Config::set('license.leeway', 60);
        [$account, $team, $actor] = $this->makeOwner();

        $claims = [ 'nbf' => time() + 3600 ];
        $token = $this->makeToken($claims, 'testsecret');
        $res = $this->postJson('/api/v1/license/activate', ['token' => $token]);
        $res->assertStatus(422)->assertJsonPath('data.active', false);
    }

    public function test_invalid_signature_is_inactive(): void
    {
        Config::set('license.secret', 'testsecret');
        [$account, $team, $actor] = $this->makeOwner();

        $claims = [ 'exp' => time() + 3600 ];
        $token = $this->makeToken($claims, 'othersecret'); // wrong secret
        $res = $this->postJson('/api/v1/license/activate', ['token' => $token]);
        $res->assertStatus(422)->assertJsonPath('data.active', false);
    }
}

