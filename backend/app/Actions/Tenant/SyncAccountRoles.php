<?php

namespace App\Actions\Tenant;

use App\Models\Account;
use App\Models\Team;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Spatie\Permission\Contracts\PermissionsTeamResolver;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SyncAccountRoles
{
    public function __invoke(Account $account, ?Team $team = null): void
    {
        $teamResolver = App::make(PermissionsTeamResolver::class);
        $permissionRegistrar = App::make(PermissionRegistrar::class);

        $defaultTeam = $team ?? $account->teams()->where('is_default', true)->first() ?? $account->teams()->first();
        $teamResolver->setPermissionsTeamId($defaultTeam?->id);
        $permissionRegistrar->setPermissionsTeamId($defaultTeam?->id);

        $guard = 'web';

        $permissions = Collection::make([
            'contacts.view',
            'contacts.view_all',
            'contacts.create',
            'contacts.update',
            'contacts.delete',
            'leads.view',
            'leads.view_all',
            'leads.create',
            'leads.update',
            'leads.delete',
            'deals.view',
            'deals.view_all',
            'deals.create',
            'deals.update',
            'deals.delete',
            'activities.view',
            'activities.view_all',
            'activities.create',
            'activities.update',
            'activities.delete',
            'companies.view',
            'companies.view_all',
            'companies.create',
            'companies.update',
            'companies.delete',
            'teams.manage',
            'roles.manage',
            // Sprint 3: products / taxes / quotes
            'products.view',
            'products.create',
            'products.update',
            'products.delete',
            'taxes.view',
            'taxes.create',
            'taxes.update',
            'taxes.delete',
            'quotes.view',
            'quotes.view_all',
            'quotes.create',
            'quotes.update',
            'quotes.delete',
            'quotes.send',
            'quotes.export',
            'approve_discount',
            // Sprint 4: invoices
            'invoices.view',
            'invoices.view_all',
            'invoices.create',
            'invoices.update',
            'invoices.delete',
            'invoices.send',
            'invoices.export',
            // Sprint 4: payments (RBAC names prepared; endpoints implemented for create/delete)
            'payments.view',
            'payments.create',
            'payments.delete',
            // Sprint 4: credit notes (RBAC names prepared; endpoints to implement)
            'credit_notes.view',
            'credit_notes.create',
            'credit_notes.update',
            'credit_notes.delete',
            'credit_notes.export',
            // Sprint 4+: automations/workflows
            'workflows.view',
            'workflows.create',
            'workflows.update',
            'workflows.delete',
            'workflows.run',
            'workflow.view',
            'workflow.edit',
            'workflow.run_simulate',
            'workflow.run_execute',
            'workflow.runs.view',
            // Sprint 5: reports
            'reports.view',
            'reports.view_all',
            // i18n management (Localization Manager)
            'i18n.manage',
            // Agents
            'agents.view',
            'agents.manage',
            'agents.approve_actions',
        ])->mapWithKeys(function (string $name) use ($account, $guard) {
            $permission = Permission::query()->firstOrCreate(
                [
                    'account_id' => $account->id,
                    'name' => $name,
                    'guard_name' => $guard,
                ]
            );

            return [$name => $permission];
        });

        $rolePermissions = [
            'owner' => $permissions->keys()->all(),
            'admin' => $permissions->keys()->all(),
            'sales_manager' => [
                'contacts.view',
                'contacts.create',
                'contacts.update',
                'leads.view',
                'leads.create',
                'leads.update',
                'deals.view',
                'deals.create',
                'deals.update',
                'activities.view',
                'activities.create',
                'activities.update',
                'companies.view',
                'companies.create',
                'companies.update',
                // Quotes permissions
                'quotes.view', 'quotes.create', 'quotes.update',
                // View products/taxes
                'products.view', 'taxes.view',
                // Invoices basic permissions
                'invoices.view', 'invoices.create', 'invoices.update',
                // Payments basic visibility (optional)
                'payments.view',
                // Basic reporting access
                'reports.view', 'reports.view_all',
                'agents.view',
            ],
            'sales_rep' => [
                'contacts.view',
                'contacts.create',
                'contacts.update',
                'leads.view',
                'leads.create',
                'leads.update',
                'deals.view',
                'deals.create',
                'deals.update',
                'activities.view',
                'activities.create',
                'activities.update',
                'companies.view',
                'companies.create',
                'companies.update',
                // Quotes permissions
                'quotes.view', 'quotes.create', 'quotes.update',
                // View products/taxes
                'products.view', 'taxes.view',
                // Invoices basic permissions
                'invoices.view', 'invoices.create', 'invoices.update',
                // Payments basic visibility (optional)
                'payments.view',
                // Basic reporting access (optional)
                'reports.view',
            ],
            'finance' => [
                'contacts.view',
                'leads.view',
                'deals.view',
                'activities.view',
                'companies.view',
                // Likely to need invoices visibility in finance
                'invoices.view',
                // Payments visibility for reconciliation
                'payments.view',
                // Credit notes management for finance
                'credit_notes.view', 'credit_notes.create', 'credit_notes.export',
                // Automations view only
                'workflows.view',
                'workflow.view',
                'workflow.runs.view',
                // Reporting access for finance
                'reports.view', 'reports.view_all',
                'agents.view',
            ],
            'analyst' => [
                'contacts.view',
                'leads.view',
                'deals.view',
                'activities.view',
                'companies.view',
                'invoices.view',
                'workflows.view',
                'workflow.view',
                'workflow.runs.view',
                // Reporting access for analysts
                'reports.view',
                'agents.view',
            ],
        ];

        $teamKey = config('permission.column_names.team_foreign_key', 'team_id');

        foreach ($rolePermissions as $roleName => $permissionKeys) {
            // Ensure role is created for the targeted team (when teams are enabled)
            $attrsTeam = [
                'account_id' => $account->id,
                'name' => $roleName,
                'guard_name' => $guard,
            ];
            if ($defaultTeam) {
                $attrsTeam[$teamKey] = $defaultTeam->id;
            }

            $roleTeam = Role::query()->firstOrCreate($attrsTeam, ['guard_name' => $guard]);
            $roleTeam->syncPermissions($permissions->only($permissionKeys));

            // Also sync a global (team=null) legacy role for backward compatibility
            $attrsGlobal = [
                'account_id' => $account->id,
                'name' => $roleName,
                'guard_name' => $guard,
            ];
            $roleGlobal = Role::query()->firstOrCreate($attrsGlobal, ['guard_name' => $guard]);
            $roleGlobal->syncPermissions($permissions->only($permissionKeys));
        }

        $teamResolver->setPermissionsTeamId(null);
        $permissionRegistrar->setPermissionsTeamId(null);
    }
}
