<?php

namespace Tests\Feature\Workflows;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use App\Models\WorkflowTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class WorkflowTemplatesFeatureFilterTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsOwnerWithFeatures(array $features): array
    {
        $account = Account::factory()->create(['features' => $features]);
        $team = Team::factory()->for($account)->default()->create();
        $user = User::factory()->for($account)->for($team)->create();
        app(SyncAccountRoles::class)($account, $team);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        $user->assignRole('owner');
        $registrar->setPermissionsTeamId(null);
        Sanctum::actingAs($user);

        return [$account, $team, $user];
    }

    public function test_system_templates_are_filtered_by_required_features(): void
    {
        [$account, $team, $user] = $this->actingAsOwnerWithFeatures([
            'packs' => ['base'],
            'automations' => true,
            'agents_ai' => false,
        ]);

        Config::set('workflows.templates', [
            [
                'id' => 'base-visible',
                'name' => 'Base visible',
                'type' => 'invoice_due_reminders',
                'definition_json' => ['days' => [0]],
            ],
            [
                'id' => 'ai-hidden',
                'name' => 'AI hidden',
                'type' => 'invoice_due_reminders',
                'definition_json' => ['days' => [0]],
                'required_features' => ['agents_ai'],
            ],
        ]);

        $resp = $this->getJson('/api/v1/workflows/templates')->assertOk();
        $ids = collect((array) $resp->json('data'))->pluck('id')->all();

        $this->assertContains('base-visible', $ids);
        $this->assertNotContains('ai-hidden', $ids);
    }

    public function test_account_templates_are_filtered_by_feature_tags(): void
    {
        [$account, $team, $user] = $this->actingAsOwnerWithFeatures([
            'packs' => ['base'],
            'automations' => true,
            'agents_ai' => false,
        ]);

        WorkflowTemplate::query()->create([
            'account_id' => $account->id,
            'name' => 'Visible account template',
            'type' => 'invoice_due_reminders',
            'definition_json' => ['days' => [0]],
            'tags' => ['team'],
            'created_by' => $user->id,
            'is_system' => false,
        ]);
        WorkflowTemplate::query()->create([
            'account_id' => $account->id,
            'name' => 'Hidden account template',
            'type' => 'invoice_due_reminders',
            'definition_json' => ['days' => [0]],
            'tags' => ['feature:agents_ai'],
            'created_by' => $user->id,
            'is_system' => false,
        ]);

        $resp = $this->getJson('/api/v1/workflows/templates')->assertOk();
        $names = collect((array) $resp->json('data'))->pluck('name')->all();

        $this->assertContains('Visible account template', $names);
        $this->assertNotContains('Hidden account template', $names);
    }
}

