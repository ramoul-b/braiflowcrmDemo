<?php

namespace Tests\Feature\Activities;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Activity;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ActivityApiTest extends TestCase
{
    use RefreshDatabase;

    private function actingOwner(): array
    {
        $account = Account::factory()->create();
        $team = Team::factory()->default()->for($account)->create();
        $user = User::factory()->for($account)->for($team)->create(['password' => Hash::make('password')]);
        app(SyncAccountRoles::class)($account, $team);
        $reg = app(PermissionRegistrar::class);
        $reg->setPermissionsTeamId($team->id);
        $user->assignRole('owner');
        $reg->setPermissionsTeamId(null);
        $this->actingAs($user);
        return [$account, $team, $user];
    }

    public function test_crud_and_complete_activity(): void
    {
        [$account, $team, $user] = $this->actingOwner();

        $create = $this->postJson('/api/v1/activities', [
            'type' => 'task',
            'subject' => 'Call back client',
            'due_at' => now()->addDay()->toISOString(),
        ]);
        $create->assertCreated();
        $id = $create->json('data.id');

        $list = $this->getJson('/api/v1/activities?per_page=15');
        $list->assertOk()->assertJsonFragment(['subject' => 'Call back client']);

        $complete = $this->postJson("/api/v1/activities/{$id}/complete");
        $complete->assertOk();

        $uncomplete = $this->postJson("/api/v1/activities/{$id}/uncomplete");
        $uncomplete->assertOk();

        $delete = $this->deleteJson("/api/v1/activities/{$id}");
        $delete->assertNoContent();
    }
}

