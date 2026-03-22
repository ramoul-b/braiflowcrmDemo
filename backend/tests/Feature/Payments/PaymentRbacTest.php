<?php

namespace Tests\Feature\Payments;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PaymentRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function makeUsers(): array
    {
        $account = Account::factory()->create();
        $team = Team::factory()->for($account)->default()->create();
        $owner = User::factory()->for($account)->for($team)->create();
        $sales = User::factory()->for($account)->for($team)->create();

        app(SyncAccountRoles::class)($account, $team);
        /** @var PermissionRegistrar $registrar */
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($team->id);
        $owner->assignRole('owner');
        $sales->assignRole('sales_manager');
        $registrar->setPermissionsTeamId(null);

        return [$account, $team, $owner, $sales];
    }

    public function test_payments_create_requires_permission(): void
    {
        [$account, $team, $owner, $sales] = $this->makeUsers();

        // As sales_manager (no payments.create), create invoice
        Sanctum::actingAs($sales);
        $resInv = $this->postJson('/api/v1/invoices', [
            'currency' => 'EUR',
            'lines' => [ ['description' => 'A', 'qty' => 1, 'unit_price' => 50, 'tax_rate' => 0] ],
        ]);
        $resInv->assertCreated();
        $invoiceId = $resInv->json('data.id');

        // Attempt to add payment → 403
        $resPay = $this->postJson("/api/v1/invoices/{$invoiceId}/payments", [
            'amount' => 10,
            'method' => 'cash',
        ]);
        $resPay->assertStatus(403);

        // As owner (has payments.create) → 201
        Sanctum::actingAs($owner);
        $ok = $this->postJson("/api/v1/invoices/{$invoiceId}/payments", [
            'amount' => 10,
            'method' => 'cash',
        ]);
        $ok->assertCreated();
    }

    public function test_payments_delete_requires_permission(): void
    {
        [$account, $team, $owner, $sales] = $this->makeUsers();

        Sanctum::actingAs($owner);
        $resInv = $this->postJson('/api/v1/invoices', [
            'currency' => 'EUR',
            'lines' => [ ['description' => 'A', 'qty' => 1, 'unit_price' => 50, 'tax_rate' => 0] ],
        ]);
        $invoiceId = $resInv->json('data.id');
        $this->postJson("/api/v1/invoices/{$invoiceId}/payments", [
            'amount' => 10,
            'method' => 'cash',
        ])->assertCreated();
        $invoice = $this->getJson("/api/v1/invoices/{$invoiceId}");
        $paymentId = $invoice->json('data.payments.0.id');

        // As sales_manager (no payments.delete) → 403
        Sanctum::actingAs($sales);
        $resDel = $this->deleteJson("/api/v1/payments/{$paymentId}");
        $resDel->assertStatus(403);

        // As owner → 204
        Sanctum::actingAs($owner);
        $this->deleteJson("/api/v1/payments/{$paymentId}")->assertNoContent();
    }
}

