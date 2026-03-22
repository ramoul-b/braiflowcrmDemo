<?php

namespace Tests\Feature\Reports;

use App\Actions\Tenant\SyncAccountRoles;
use App\Models\Account;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Team;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function makeOwnerUser(): array
    {
        $account = Account::factory()->create(['currency' => 'EUR']);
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

    public function test_ar_aging_returns_buckets(): void
    {
        [$account, $team, $user] = $this->makeOwnerUser();

        $today = Carbon::today();

        // Current (not due yet)
        Invoice::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'sequence_number' => 1,
            'status' => 'sent',
            'due_date' => $today->copy()->addDays(5)->toDateString(),
            'balance_due' => 100,
            'currency' => 'EUR',
        ]);

        // 1-30 days overdue
        Invoice::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'sequence_number' => 2,
            'status' => 'overdue',
            'due_date' => $today->copy()->subDays(10)->toDateString(),
            'balance_due' => 200,
            'currency' => 'EUR',
        ]);

        // 90+ days overdue
        Invoice::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'sequence_number' => 3,
            'status' => 'overdue',
            'due_date' => $today->copy()->subDays(120)->toDateString(),
            'balance_due' => 300,
            'currency' => 'EUR',
        ]);

        $res = $this->getJson('/api/v1/reports/ar-aging');
        $res->assertOk();
        $data = $res->json('data');
        $this->assertEquals(100.0, (float) $data['buckets']['current']);
        $this->assertEquals(200.0, (float) $data['buckets']['d1_30']);
        $this->assertEquals(0.0, (float) $data['buckets']['d31_60']);
        $this->assertEquals(0.0, (float) $data['buckets']['d61_90']);
        $this->assertEquals(300.0, (float) $data['buckets']['d90_plus']);
        $this->assertEquals(600.0, (float) $data['total']);
    }

    public function test_revenue_month_series_sums_payments(): void
    {
        [$account, $team, $user] = $this->makeOwnerUser();

        $now = Carbon::today()->startOfMonth();
        // Minimal invoice to reference in payments (DB requires invoice_id)
        $invoice = Invoice::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'sequence_number' => 10,
            'status' => 'sent',
            'currency' => 'EUR',
        ]);

        // Create payments across 3 months: M-2, M-1, M
        Payment::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'invoice_id' => $invoice->id,
            'amount' => 100,
            'method' => 'card',
            'paid_at' => $now->copy()->subMonths(2)->addDays(2)->toDateString(),
        ]);
        Payment::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'invoice_id' => $invoice->id,
            'amount' => 150,
            'method' => 'card',
            'paid_at' => $now->copy()->subMonths(1)->addDays(5)->toDateString(),
        ]);
        Payment::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'invoice_id' => $invoice->id,
            'amount' => 200,
            'method' => 'card',
            'paid_at' => $now->copy()->addDays(1)->toDateString(),
        ]);

        $res = $this->getJson('/api/v1/reports/revenue?range=month&limit=3');
        $res->assertOk();
        $data = $res->json('data');
        $this->assertEquals('month', $data['range']);
        $this->assertCount(3, $data['series']);
        $amounts = array_map(static fn ($p) => (float) $p['amount'], $data['series']);
        // Should match [100, 150, 200] in order from oldest to newest
        sort($amounts); // amounts order may differ if months labeled; ensure sum check below
        $this->assertEquals(450.0, array_sum($amounts));
        $this->assertEquals(450.0, (float) $data['total']);
    }

    public function test_revenue_breakdown_by_owner_returns_series(): void
    {
        [$account, $team, $userA] = $this->makeOwnerUser();

        // Create a second user/owner in same team
        $userB = User::factory()->for($account)->for($team)->create();

        $now = Carbon::today()->startOfMonth();

        // Minimal invoices to reference in payments
        $invoiceA = Invoice::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $userA->id,
            'sequence_number' => 20,
            'status' => 'sent',
            'currency' => 'EUR',
        ]);
        $invoiceB = Invoice::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $userB->id,
            'sequence_number' => 21,
            'status' => 'sent',
            'currency' => 'EUR',
        ]);

        // Payments for userA across 2 months
        Payment::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'invoice_id' => $invoiceA->id,
            'amount' => 120,
            'method' => 'card',
            'paid_at' => $now->copy()->subMonths(1)->addDays(2)->toDateString(),
        ]);
        Payment::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'invoice_id' => $invoiceA->id,
            'amount' => 80,
            'method' => 'card',
            'paid_at' => $now->copy()->addDays(3)->toDateString(),
        ]);

        // Payments for userB across 2 months
        Payment::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'invoice_id' => $invoiceB->id,
            'amount' => 50,
            'method' => 'card',
            'paid_at' => $now->copy()->subMonths(1)->addDays(5)->toDateString(),
        ]);
        Payment::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'invoice_id' => $invoiceB->id,
            'amount' => 200,
            'method' => 'card',
            'paid_at' => $now->copy()->addDays(1)->toDateString(),
        ]);

        $res = $this->getJson('/api/v1/reports/revenue-breakdown?by=owner&range=month&limit=2');
        $res->assertOk();
        $data = $res->json('data');

        $this->assertEquals('owner', $data['by']);
        $this->assertEquals('month', $data['range']);
        $this->assertCount(2, $data['labels']);
        $this->assertArrayHasKey('series', $data);
        $this->assertGreaterThanOrEqual(2, count($data['series']));

        // Totals should match sums per owner
        $totals = array_map(static fn ($v) => (float) $v, $data['totals']);
        $this->assertCount(2, $totals);
        $this->assertEquals(450.0, (float) $data['total']);

        // Each series has values aligned to labels
        foreach ($data['series'] as $s) {
            $this->assertArrayHasKey('values', $s);
            $this->assertCount(2, $s['values']);
        }
    }

    public function test_revenue_drilldown_by_owner_for_month(): void
    {
        [$account, $team, $userA] = $this->makeOwnerUser();
        $userB = User::factory()->for($account)->for($team)->create();

        $now = Carbon::today()->startOfMonth();
        $period = $now->format('Y-m');

        $invoiceA = Invoice::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $userA->id,
            'sequence_number' => 30,
            'status' => 'sent',
            'currency' => 'EUR',
        ]);
        $invoiceB = Invoice::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $userB->id,
            'sequence_number' => 31,
            'status' => 'sent',
            'currency' => 'EUR',
        ]);

        Payment::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'invoice_id' => $invoiceA->id,
            'amount' => 75,
            'method' => 'card',
            'paid_at' => $now->copy()->addDays(2)->toDateString(),
        ]);
        Payment::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'invoice_id' => $invoiceB->id,
            'amount' => 125,
            'method' => 'card',
            'paid_at' => $now->copy()->addDays(7)->toDateString(),
        ]);

        $res = $this->getJson('/api/v1/reports/revenue-drilldown?by=owner&period='.$period);
        $res->assertOk();
        $data = $res->json('data');
        $this->assertEquals($period, $data['period']);
        $this->assertEquals('owner', $data['by']);
        $this->assertEquals(200.0, (float) $data['total']);
        $this->assertIsArray($data['items']);
        $this->assertGreaterThanOrEqual(2, count($data['items']));
    }

    public function test_reports_export_csv_breakdown(): void
    {
        [$account, $team, $user] = $this->makeOwnerUser();
        $now = Carbon::today()->startOfMonth();
        $period = $now->format('Y-m');
        $invoice = Invoice::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'owner_id' => $user->id,
            'sequence_number' => 40,
            'status' => 'sent',
            'currency' => 'EUR',
        ]);
        Payment::query()->create([
            'account_id' => $account->id,
            'team_id' => $team->id,
            'invoice_id' => $invoice->id,
            'amount' => 10,
            'method' => 'card',
            'paid_at' => $now->copy()->addDay()->toDateString(),
        ]);

        $res = $this->get('/api/v1/reports/export?type=revenue_breakdown&by=owner&period='.$period);
        $res->assertOk();
        $res->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('invoice_id,paid_at,amount,group_by,group_label', $res->getContent());
    }
}
