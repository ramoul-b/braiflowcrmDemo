<?php

use App\Http\Controllers\Api\V1\ContactController;
use App\Http\Controllers\Api\V1\ContactImportController;
use App\Http\Controllers\Api\V1\LeadController;
use App\Http\Controllers\Api\V1\CompanyController;
use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\TeamController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\CreditNoteController;
use App\Http\Controllers\Api\V1\WorkflowController;
use App\Http\Controllers\Api\V1\AgentController;
use App\Http\Controllers\Api\V1\AgentActionController;
use App\Http\Controllers\Api\V1\SearchController;
use App\Http\Controllers\Api\V1\PipelineController;
use App\Http\Controllers\Api\V1\DealController;
use App\Http\Controllers\Api\V1\ActivityController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ProductImportController;
use App\Http\Controllers\Api\V1\TaxController;
use App\Http\Controllers\Api\V1\QuoteController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\It\FpaController as ItFpaController;
use App\Http\Controllers\Api\V1\It\SdiController as ItSdiController;
use App\Http\Controllers\Api\V1\ReportsController;
use App\Http\Controllers\Api\V1\RbacController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\SectorController;
use App\Http\Controllers\Api\V1\LicenseController;
use App\Http\Controllers\Api\V1\SearchAdminController;
use App\Http\Controllers\Api\V1\Fr\FranceController as FrFranceController;
use App\Http\Controllers\Api\V1\Fr\FacturxController as FrFacturxController;
use App\Http\Controllers\Api\V1\Fr\VatController as FrVatController;
use App\Http\Controllers\Api\V1\I18nController;
use App\Http\Controllers\Api\V1\SettingsController;
use App\Http\Controllers\Api\V1\PortalAuthController;
use App\Http\Controllers\Api\V1\PortalController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\AiController;
use App\Http\Controllers\Api\V1\AdminAiController;
use App\Http\Controllers\Api\V1\ChatLeadIngestionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\PermissionRegistrar;

Route::prefix('v1')->group(function (): void {
    require __DIR__.'/auth.php';

    Route::middleware(['auth:sanctum', 'permissions.team', 'locale', 'license', 'throttle:120,1'])->group(function (): void {
        Route::get('/me', [AccountController::class, 'me']);
        Route::get('/me/teams', [AccountController::class, 'teams']);
        Route::patch('/me/team', [AccountController::class, 'switchTeam']);
        Route::get('/dashboard/config', [DashboardController::class, 'config']);
        Route::get('/dashboard/widgets', [DashboardController::class, 'widgets']);
        Route::get('/dashboard/widgets/{key}', [DashboardController::class, 'widget']);
        Route::put('/dashboard/overrides', [DashboardController::class, 'saveOverrides']);

        // Place explicit routes BEFORE resource to avoid being captured by /contacts/{contact}
        Route::get('contacts/export', [ContactController::class, 'export']);
        Route::apiResource('contacts', ContactController::class);
        Route::post('contacts/import', [ContactController::class, 'import'])->middleware('permission:contacts.create');
        Route::post('contacts/import/preview', [ContactImportController::class, 'preview'])->middleware('permission:contacts.create');
        Route::post('contacts/import/execute', [ContactImportController::class, 'execute'])->middleware('permission:contacts.create');
        Route::apiResource('leads', LeadController::class);
        Route::post('leads/{lead}/convert', [LeadController::class, 'convert']);
        Route::apiResource('companies', CompanyController::class);
        Route::apiResource('teams', TeamController::class)->only(['index','show','store','update','destroy']);
        Route::post('teams/{team}/members', [TeamController::class, 'addMember']);
        Route::get('teams/{team}/members', [TeamController::class, 'members']);
        Route::delete('teams/{team}/members/{user}', [TeamController::class, 'removeMember']);
        Route::post('companies/{company}/contacts/{contact}', [CompanyController::class, 'linkContact']);
        Route::delete('companies/{company}/contacts/{contact}', [CompanyController::class, 'unlinkContact']);
        Route::get('search', SearchController::class);

        // Pipelines / Stages / Kanban (require deals.view)
        Route::get('pipelines', [PipelineController::class, 'index'])->middleware('permission:deals.view');
        Route::get('pipelines/{pipeline}/stages', [PipelineController::class, 'stages'])->middleware('permission:deals.view');
        Route::get('pipelines/{pipeline}/kanban', [PipelineController::class, 'kanban'])->middleware('permission:deals.view');

        // Pipelines / Stages management (CRUD) — restricted to deals.update/delete
        Route::post('pipelines', [\App\Http\Controllers\Api\V1\PipelineAdminController::class, 'store'])
            ->middleware('permission:deals.update');
        Route::put('pipelines/{pipeline}', [\App\Http\Controllers\Api\V1\PipelineAdminController::class, 'update'])
            ->middleware('permission:deals.update');
        Route::delete('pipelines/{pipeline}', [\App\Http\Controllers\Api\V1\PipelineAdminController::class, 'destroy'])
            ->middleware('permission:deals.delete');
        Route::post('pipelines/{pipeline}/stages', [\App\Http\Controllers\Api\V1\PipelineAdminController::class, 'storeStage'])
            ->middleware('permission:deals.update');
        Route::put('stages/{stage}', [\App\Http\Controllers\Api\V1\PipelineAdminController::class, 'updateStage'])
            ->middleware('permission:deals.update');
        Route::delete('stages/{stage}', [\App\Http\Controllers\Api\V1\PipelineAdminController::class, 'destroyStage'])
            ->middleware('permission:deals.delete');
        Route::patch('pipelines/{pipeline}/stages/reorder', [\App\Http\Controllers\Api\V1\PipelineAdminController::class, 'reorderStages'])
            ->middleware('permission:deals.update');

        // Deals
        Route::apiResource('deals', DealController::class)->only(['index','show','store','update','destroy']);
        Route::patch('deals/{deal}/move', [DealController::class, 'move']);

        // Products
        Route::apiResource('products', ProductController::class);
        Route::post('products/import/preview', [ProductImportController::class, 'preview'])->middleware('permission:products.create');
        Route::post('products/import/execute', [ProductImportController::class, 'execute'])->middleware('permission:products.create');

        // Taxes
        Route::apiResource('taxes', TaxController::class);

        // Quotes
        Route::apiResource('quotes', QuoteController::class);
        Route::post('quotes/{quote}/pdf', [QuoteController::class, 'pdf']);
        Route::get('quotes/{quote}/pdf', [QuoteController::class, 'pdfGet']);
        Route::post('quotes/{quote}/send', [QuoteController::class, 'send']);
        Route::get('quotes/{quote}/preview', [QuoteController::class, 'preview']);
        Route::get('quotes/{quote}/public-link', [QuoteController::class, 'publicLink']);
        Route::post('quotes/{quote}/accept', [QuoteController::class, 'accept']);
        Route::post('quotes/{quote}/decline', [QuoteController::class, 'decline']);
        Route::post('quotes/{quote}/submit_for_approval', [QuoteController::class, 'submitForApproval']);
        Route::post('quotes/{quote}/approve', [QuoteController::class, 'approve']);
        Route::post('quotes/{quote}/reject', [QuoteController::class, 'reject']);
        Route::post('quotes/{quote}/convert-to-invoice', [QuoteController::class, 'convertToInvoice']);

        // Invoices
        Route::apiResource('invoices', InvoiceController::class);
        Route::post('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf']);
        Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdfGet']);
        Route::post('invoices/{invoice}/send', [InvoiceController::class, 'send']);
        Route::get('invoices/{invoice}/public-link', [InvoiceController::class, 'publicLink']);
        Route::post('invoices/{invoice}/credit-notes', [CreditNoteController::class, 'storeForInvoice'])
            ->middleware('permission:credit_notes.create');

        // Credit Notes
        Route::post('credit-notes', [CreditNoteController::class, 'store'])
            ->middleware('permission:credit_notes.create');
        Route::get('credit-notes/{credit}/pdf', [CreditNoteController::class, 'pdf'])
            ->middleware('permission:credit_notes.export');
        Route::post('credit-notes/{credit}/pdf', [CreditNoteController::class, 'pdfPost'])
            ->middleware('permission:credit_notes.export');
        // Payments
        Route::post('invoices/{invoice}/payments', [PaymentController::class, 'store']);
        Route::delete('payments/{payment}', [PaymentController::class, 'destroy']);
        // (legacy duplicates removed)
        // Workflows (Automations)
        Route::middleware('feature:automations')->group(function (): void {
            Route::get('workflows/templates', [WorkflowController::class, 'templates']);
            Route::post('workflows/validate', [WorkflowController::class, 'validateDefinition']);
            Route::apiResource('workflows', WorkflowController::class);
            Route::post('workflows/{workflow}/run-test', [WorkflowController::class, 'runTest'])
                ->middleware('feature.quota:automations,workflow_run_test');
            Route::get('workflows/{workflow}/logs', [WorkflowController::class, 'logs']);
            Route::post('workflows/{workflow}/save-template', [WorkflowController::class, 'saveTemplate']);
            Route::get('workflows/{workflow}/runs', [WorkflowController::class, 'runs']);
            Route::get('workflows/{workflow}/runs/{runId}', [WorkflowController::class, 'runDetail']);
            Route::get('workflows/{workflow}/runs/export', [WorkflowController::class, 'exportRuns']);
            Route::get('workflows/{workflow}/runs/{runId}/export', [WorkflowController::class, 'exportRunDetail']);
            Route::post('workflows/{workflow}/runs/{runId}/retry', [WorkflowController::class, 'retryRunItem']);
            Route::post('workflows/{workflow}/publish', [WorkflowController::class, 'publish']);
            Route::post('workflows/{workflow}/enable', [WorkflowController::class, 'enable']);
            Route::post('workflows/{workflow}/disable', [WorkflowController::class, 'disable']);
            Route::post('workflows/{workflow}/duplicate', [WorkflowController::class, 'duplicate']);
        });

        // Agents
        Route::middleware('feature:agents_ai')->group(function (): void {
            Route::apiResource('agents', AgentController::class);
            Route::post('agents/{agent}/activate', [AgentController::class, 'activate']);
            Route::post('agents/{agent}/deactivate', [AgentController::class, 'deactivate']);
            Route::post('agents/{agent}/test-run', [AgentController::class, 'testRun']);
            Route::get('agents/{agent}/runs', [AgentController::class, 'runs']);
            Route::get('agents/{agent}/runs/{runId}', [AgentController::class, 'runDetail']);
            Route::get('agents/{agent}/logs', [AgentController::class, 'logs']);
            Route::get('agents/{agent}/config-versions', [AgentController::class, 'configVersions']);
            Route::post('agents/{agent}/config-versions/{versionId}/restore', [AgentController::class, 'restoreConfigVersion']);
            Route::get('agent-actions', [AgentActionController::class, 'index'])
                ->middleware('permission:agents.approve_actions');
            Route::post('agent-actions/{action}/approve', [AgentActionController::class, 'approve'])
                ->middleware('permission:agents.approve_actions');
            Route::post('agent-actions/{action}/reject', [AgentActionController::class, 'reject'])
                ->middleware('permission:agents.approve_actions');
            Route::post('agent-actions/{action}/execute', [AgentActionController::class, 'execute'])
                ->middleware(['permission:agents.manage', 'feature:agents_ai_auto', 'feature.quota:agents_ai_auto,agent_action_execute_auto']);
        });

        // AI helpers (P1)
        Route::prefix('ai')->middleware(['feature:agents_ai', 'permission:agents.view'])->group(function (): void {
            Route::post('summaries', [AiController::class, 'summarize']);
            Route::post('draft-email', [AiController::class, 'draftEmail']);
        });

        // Activities
        Route::apiResource('activities', ActivityController::class)->only(['index','store','update','destroy']);
        Route::post('activities/{activity}/complete', [ActivityController::class, 'complete']);
        Route::post('activities/{activity}/uncomplete', [ActivityController::class, 'uncomplete']);

        // Italy Pack: FatturaPA & SDI
        Route::prefix('it/fpa')->middleware('pack:italy')->group(function (): void {
            // FatturaPA XML generation and retrieval
            Route::post('invoices/{invoice}/xml', [ItFpaController::class, 'generate']);
            Route::get('invoices/{invoice}/xml', [ItFpaController::class, 'get']);
            Route::get('invoices/{invoice}/xml/status', [ItFpaController::class, 'status']);

            // SDI submission & status
            Route::post('invoices/{invoice}/send', [ItSdiController::class, 'send']);
            Route::get('invoices/{invoice}/status', [ItSdiController::class, 'status']);
        });

        // Reports (basic): A/R aging and revenue
        Route::prefix('reports')->group(function (): void {
            Route::get('ar-aging', [ReportsController::class, 'arAging'])->middleware('permission:reports.view');
            Route::get('revenue', [ReportsController::class, 'revenue'])->middleware('permission:reports.view');
            Route::get('revenue-breakdown', [ReportsController::class, 'revenueBreakdown'])->middleware('permission:reports.view');
            Route::get('revenue-drilldown', [ReportsController::class, 'revenueDrilldown'])->middleware('permission:reports.view');
            Route::get('export', [ReportsController::class, 'export'])->middleware('permission:reports.view');
        });

        // RBAC Administration (owner/admin) — protected by roles.manage
        Route::prefix('rbac')->middleware('permission:roles.manage')->group(function (): void {
            Route::get('permissions', [RbacController::class, 'permissions']);
            Route::get('roles', [RbacController::class, 'roles']);
            Route::get('users/{user}/roles', [RbacController::class, 'userRoles']);
            Route::post('users/{user}/roles', [RbacController::class, 'assignRole']);
            Route::delete('users/{user}/roles/{role}', [RbacController::class, 'revokeRole']);
            Route::put('roles/{role}/permissions', [RbacController::class, 'syncRolePermissions']);
            Route::post('roles', [RbacController::class, 'createRole']);
            Route::post('roles/duplicate', [RbacController::class, 'duplicateRole']);
            Route::delete('roles/{role}', [RbacController::class, 'deleteRole']);
        });

        // Users (account scope) — require teams.manage for management
        Route::get('users', [UserController::class, 'index'])->middleware('permission:teams.manage');
        // Lightweight directory search (name/email) for owner autocomplete — authenticated
        Route::get('directory/users', [UserController::class, 'directory']);
        Route::post('users', [UserController::class, 'store'])->middleware('permission:teams.manage');

        // Sectors catalog (read-only)
        Route::get('sectors', [SectorController::class, 'index']);

        // Admin tools (roles.manage)
        Route::prefix('admin')->middleware('permission:roles.manage')->group(function (): void {
            Route::get('metrics', [\App\Http\Controllers\Api\V1\AdminMetricsController::class, 'metrics']);
            Route::get('ai/usage', [AdminAiController::class, 'usage'])->middleware('feature:agents_ai');
            Route::get('ai/usage/export', [AdminAiController::class, 'export'])->middleware('feature:agents_ai');
            Route::get('audit', [\App\Http\Controllers\Api\V1\AdminAuditController::class, 'index']);
            Route::get('audit/export', [\App\Http\Controllers\Api\V1\AdminAuditController::class, 'export']);
            Route::get('users/{user}/sessions', [\App\Http\Controllers\Api\V1\AdminSessionsController::class, 'index']);
            Route::delete('users/{user}/sessions/{session}', [\App\Http\Controllers\Api\V1\AdminSessionsController::class, 'destroy']);
            Route::post('search/reindex', [SearchAdminController::class, 'reindex']);
            // RGPD requests
            Route::get('rgpd/requests', [\App\Http\Controllers\Api\V1\AdminRgpdController::class, 'index']);
            Route::post('rgpd/requests/{gdpr}/accept', [\App\Http\Controllers\Api\V1\AdminRgpdController::class, 'accept']);
            Route::post('rgpd/requests/{gdpr}/reject', [\App\Http\Controllers\Api\V1\AdminRgpdController::class, 'reject']);

            // Webhooks
            Route::get('webhooks', [\App\Http\Controllers\Api\V1\AdminWebhooksController::class, 'index']);
            Route::post('webhooks', [\App\Http\Controllers\Api\V1\AdminWebhooksController::class, 'store']);
            Route::put('webhooks/{webhook}', [\App\Http\Controllers\Api\V1\AdminWebhooksController::class, 'update']);
            Route::delete('webhooks/{webhook}', [\App\Http\Controllers\Api\V1\AdminWebhooksController::class, 'destroy']);
            Route::post('webhooks/{webhook}/rotate', [\App\Http\Controllers\Api\V1\AdminWebhooksController::class, 'rotate']);
            Route::post('webhooks/{webhook}/test', [\App\Http\Controllers\Api\V1\AdminWebhooksController::class, 'test']);

            // Ops
            Route::get('ops/queues', [\App\Http\Controllers\Api\V1\AdminOpsController::class, 'queues']);
            Route::post('ops/queues/retry-last-failed', [\App\Http\Controllers\Api\V1\AdminOpsController::class, 'retryLastFailed']);

            // Templates
            Route::get('templates/{key}', [\App\Http\Controllers\Api\V1\AdminTemplatesController::class, 'show']);
            Route::put('templates/{key}', [\App\Http\Controllers\Api\V1\AdminTemplatesController::class, 'update']);
            Route::post('templates/{key}/test', [\App\Http\Controllers\Api\V1\AdminTemplatesController::class, 'test']);

            // Usage
            Route::get('usage', [\App\Http\Controllers\Api\V1\AdminUsageController::class, 'usage']);
        });

        // Settings & Branding (roles.manage)
        Route::prefix('settings')->middleware('permission:roles.manage')->group(function (): void {
            Route::get('account', [SettingsController::class, 'account']);
            Route::patch('account', [SettingsController::class, 'updateAccount']);
            Route::post('account/logo', [SettingsController::class, 'uploadLogo']);
        });

        // License endpoints (status open to authenticated, activation requires roles.manage)
        Route::get('license', [LicenseController::class, 'status']);
        Route::post('license/activate', [LicenseController::class, 'activate'])->middleware('permission:roles.manage');

        // France Pack: Legal settings
        Route::prefix('fr')->middleware(['pack:france','permission:roles.manage'])->group(function (): void {
            Route::get('account/legal', [FrFranceController::class, 'legal']);
            Route::patch('account/legal', [FrFranceController::class, 'updateLegal']);
        });

        // France Pack: Factur-X (profile Minimum)
        Route::prefix('fr/facturx')->middleware('pack:france')->group(function (): void {
            Route::post('invoices/{invoice}/xml', [FrFacturxController::class, 'generate']);
            Route::get('invoices/{invoice}/xml', [FrFacturxController::class, 'get']);
            Route::get('invoices/{invoice}/xml/status', [FrFacturxController::class, 'status']);
            Route::get('invoices/{invoice}/pdf', [FrFacturxController::class, 'pdf']);
        });

        // France Pack: TVA report (requires reports.view)
        Route::prefix('fr/reports')->middleware(['pack:france','permission:reports.view'])->group(function (): void {
            Route::get('tva', [FrVatController::class, 'tva']);
            Route::get('tva/export', [FrVatController::class, 'export']);
        });

        // i18n overrides (tenant-level) — only if enabled
        if (config('i18n.overrides_enabled')) {
            Route::prefix('i18n')->middleware(['permission:i18n.manage'])->group(function (): void {
                Route::get('overrides', [I18nController::class, 'index']);
                Route::post('overrides', [I18nController::class, 'upsert']);
                Route::delete('overrides', [I18nController::class, 'reset']);
                Route::get('versions', [I18nController::class, 'versionsIndex']);
                Route::post('versions', [I18nController::class, 'versionsCreate']);
                Route::post('versions/{id}/publish', [I18nController::class, 'versionsPublish']);
            });
        }
    });

    // Public quote endpoints (read-only / accept / decline)
    Route::prefix('public')->middleware(['locale'])->group(function (): void {
        Route::get('quotes/{token}', [\App\Http\Controllers\Api\V1\PublicQuoteController::class, 'show']);
        Route::get('quotes/{token}/preview', [\App\Http\Controllers\Api\V1\PublicQuoteController::class, 'preview']);
        Route::post('quotes/{token}/accept', [\App\Http\Controllers\Api\V1\PublicQuoteController::class, 'accept']);
        Route::post('quotes/{token}/decline', [\App\Http\Controllers\Api\V1\PublicQuoteController::class, 'decline']);

        // Public invoices (read-only + payment intent)
        Route::get('invoices/{token}', [\App\Http\Controllers\Api\V1\PublicInvoiceController::class, 'show']);
        Route::get('invoices/{token}/pdf', [\App\Http\Controllers\Api\V1\PublicInvoiceController::class, 'pdf']);
        Route::post('invoices/{token}/pay-intent', [\App\Http\Controllers\Api\V1\PublicInvoiceController::class, 'payIntent']);
        Route::post('invoices/{token}/checkout-session', [\App\Http\Controllers\Api\V1\PublicInvoiceController::class, 'checkoutSession']);

        // (no webhooks here to avoid locale constraints)
    });

    // Client Portal (magic-link auth + lightweight token)
    Route::prefix('portal')->middleware(['locale'])->group(function (): void {
        Route::post('auth/request', [PortalAuthController::class, 'requestLink'])->middleware('throttle:5,1');
        Route::get('auth/login', [PortalAuthController::class, 'login'])->middleware('throttle:10,1');
        Route::post('auth/logout', [PortalAuthController::class, 'logout']);

        Route::middleware(['portal'])->group(function (): void {
            Route::get('me', [PortalController::class, 'me']);
            Route::get('quotes', [PortalController::class, 'quotes']);
            Route::get('invoices', [PortalController::class, 'invoices']);
            Route::get('invoices/{invoice}/pdf', [PortalController::class, 'invoicePdf']);
            Route::post('invoices/{invoice}/pay-intent', [PortalController::class, 'invoicePayIntent']);
            Route::post('quotes/{quote}/accept', [PortalController::class, 'quoteAccept']);
            // RGPD self-service
            Route::get('rgpd/me/data', [\App\Http\Controllers\Api\V1\PortalRgpdController::class, 'exportData']);
            Route::post('rgpd/me/delete', [\App\Http\Controllers\Api\V1\PortalRgpdController::class, 'requestDelete']);
            Route::patch('profile', [\App\Http\Controllers\Api\V1\PortalRgpdController::class, 'rectify']);
        });
    });
    // Public webhooks (no locale)
    Route::post('public/webhooks/stripe', \App\Http\Controllers\Api\V1\StripeWebhookController::class);
    Route::post('public/integrations/chat/leads/{webhook}', ChatLeadIngestionController::class);

    // Italy SDI webhooks (public, no locale)
    Route::post('it/fpa/webhooks/sdi', [ItSdiController::class, 'webhook']);
});

// Compatibility: ensure SDI webhook is reachable even if v1 group changes
Route::post('v1/it/fpa/webhooks/sdi', [ItSdiController::class, 'webhook']);
