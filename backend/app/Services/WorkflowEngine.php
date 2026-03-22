<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Workflow;
use App\Models\WorkflowLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class WorkflowEngine
{
    /**
     * Execute the workflow definition and log results.
     * For v1, supports type 'invoice_due_reminders' and logs candidates.
     *
     * @return array{candidates:int}
     */
    public function run(Workflow $workflow, array $options = []): array
    {
        $definition = (array) $workflow->definition_json;
        $type = (string) $workflow->type;

        if ($type === 'invoice_due_reminders') {
            $days = array_values(array_filter((array) ($definition['days'] ?? [-3, 3, 15]), fn ($v) => is_numeric($v)));
            $candidates = $this->getDueInvoiceCandidates($workflow, $days);
            $createdLogs = [];

            // For v1, just log; actions (email/activity) can be added later
            foreach ($candidates as $inv) {
                $log = WorkflowLog::query()->create([
                    'account_id' => $workflow->account_id,
                    'team_id' => $workflow->team_id,
                    'workflow_id' => $workflow->id,
                    'status' => ($options['simulate'] ?? false) ? 'simulated' : 'ok',
                    'message' => 'Invoice due reminder candidate',
                    'meta' => ['invoice_id' => $inv->id, 'due_date' => optional($inv->due_date)->format('Y-m-d')],
                ]);
                $createdLogs[] = $log;

                if (! ($options['simulate'] ?? false)) {
                    $this->executeActionsForInvoice($workflow, $inv, $definition);
                }
            }

            $workflow->last_ran_at = now();
            $workflow->save();

            // Build summary
            $statusCounts = [
                'ok' => 0,
                'error' => 0,
                'skipped' => 0,
                'simulated' => 0,
            ];
            foreach ($createdLogs as $l) {
                $s = (string) $l->status;
                if (array_key_exists($s, $statusCounts)) {
                    $statusCounts[$s]++;
                } else {
                    $statusCounts[$s] = ($statusCounts[$s] ?? 0) + 1;
                }
            }

            return [
                'candidates' => count($candidates),
                'logs_created' => count($createdLogs),
                'log_ids' => array_map(fn ($l) => $l->id, $createdLogs),
                'statuses' => $statusCounts,
            ];
        }

        // Unknown workflow type
        $log = WorkflowLog::query()->create([
            'account_id' => $workflow->account_id,
            'team_id' => $workflow->team_id,
            'workflow_id' => $workflow->id,
            'status' => 'skipped',
            'message' => 'Unsupported workflow type: ' . $type,
            'meta' => [],
        ]);

        return [
            'candidates' => 0,
            'logs_created' => 1,
            'log_ids' => [$log->id],
            'statuses' => ['ok' => 0, 'error' => 0, 'skipped' => 1, 'simulated' => 0],
        ];
    }

    /**
     * @param list<int|float|string> $daysOffsets
     * @return array<int, Invoice>
     */
    public function getDueInvoiceCandidates(Workflow $workflow, array $daysOffsets): array
    {
        $query = Invoice::query()->where('account_id', $workflow->account_id);
        if ($workflow->team_id) {
            $query->where('team_id', $workflow->team_id);
        }

        $candidates = [];
        foreach ($daysOffsets as $d) {
            $d = (int) $d;
            if ($d < 0) {
                $target = now()->addDays($d)->toDateString();
                $subset = (clone $query)
                    ->whereDate('due_date', $target)
                    ->whereIn('status', ['draft','sent','overdue'])
                    ->get();
                foreach ($subset as $inv) { $candidates[(string) $inv->id] = $inv; }
            } else {
                $target = now()->subDays($d)->toDateString();
                $subset = (clone $query)
                    ->whereDate('due_date', $target)
                    ->whereIn('status', ['sent','overdue'])
                    ->get();
                foreach ($subset as $inv) { $candidates[(string) $inv->id] = $inv; }
            }
        }

        return array_values($candidates);
    }

    /**
     * @return array<int, array{type:string,status:string,reason?:string}>
     */
    public function executeActionsForInvoice(Workflow $workflow, Invoice $invoice, array $definition): array
    {
        $actions = $definition['actions'] ?? null;
        $actionsList = [];
        if (is_array($actions) && array_is_list($actions)) {
            $actionsList = array_values(array_filter($actions, fn ($action) => is_array($action)));
        } else {
            $legacy = (array) ($actions ?? ['email' => true, 'activity' => true]);
            if (! empty($legacy['email'])) {
                $actionsList[] = ['type' => 'send_email', 'payload' => (array) ($definition['email'] ?? [])];
            }
            if (! empty($legacy['activity'])) {
                $actionsList[] = ['type' => 'create_task', 'payload' => []];
            }
        }
        $results = [];

        // Ensure related data
        $invoice->loadMissing(['owner:id,email,name', 'quote.contact']);

        foreach ($actionsList as $action) {
            $type = (string) ($action['type'] ?? '');
            $payload = (array) ($action['payload'] ?? []);

            if ($type === 'send_email') {
                $to = $invoice->quote?->contact?->email;
                if (is_string($to) && $to !== '') {
                    $payload = [];
                    $cfg = (array) ($action['payload'] ?? $definition['email'] ?? []);
                    if (! empty($cfg['cc'])) {
                        $payload['cc'] = (array) $cfg['cc'];
                    }
                    if (! empty($cfg['subject'])) {
                        $payload['subject'] = (string) $cfg['subject'];
                    }
                    if (! empty($cfg['body'])) {
                        $payload['body'] = (string) $cfg['body'];
                    }
                    $payload['to'] = $to;

                    try {
                        app(\App\Services\InvoiceMailService::class)->queueSend($invoice, $payload);
                        WorkflowLog::query()->create([
                            'account_id' => $workflow->account_id,
                            'team_id' => $workflow->team_id,
                            'workflow_id' => $workflow->id,
                            'status' => 'ok',
                            'message' => 'Invoice reminder email queued',
                            'meta' => ['invoice_id' => $invoice->id, 'to' => $to],
                        ]);
                        $results[] = ['type' => 'send_email', 'status' => 'executed'];
                    } catch (\Throwable $e) {
                        WorkflowLog::query()->create([
                            'account_id' => $workflow->account_id,
                            'team_id' => $workflow->team_id,
                            'workflow_id' => $workflow->id,
                            'status' => 'error',
                            'message' => 'Failed to queue reminder email: '.$e->getMessage(),
                            'meta' => ['invoice_id' => $invoice->id],
                        ]);
                        $results[] = ['type' => 'send_email', 'status' => 'error', 'reason' => $e->getMessage()];
                    }
                } else {
                    WorkflowLog::query()->create([
                        'account_id' => $workflow->account_id,
                        'team_id' => $workflow->team_id,
                        'workflow_id' => $workflow->id,
                        'status' => 'skipped',
                        'message' => 'No contact email for invoice',
                        'meta' => ['invoice_id' => $invoice->id],
                    ]);
                    $results[] = ['type' => 'send_email', 'status' => 'skipped', 'reason' => 'missing_email'];
                }
            }

            if ($type === 'create_task' || $type === 'create_activity') {
                try {
                    \App\Models\Activity::query()->create([
                        'account_id' => $workflow->account_id,
                        'team_id' => $workflow->team_id ?: $invoice->team_id,
                        'owner_id' => $invoice->owner_id,
                        'type' => 'task',
                        'subject' => (string) ($payload['title'] ?? ('Relance facture #'.($invoice->sequence_number ?: $invoice->id))),
                        'due_at' => isset($payload['due_in_minutes']) && is_numeric($payload['due_in_minutes'])
                            ? now()->addMinutes((int) $payload['due_in_minutes'])
                            : now()->addDay(),
                        'related_type' => \App\Models\Invoice::class,
                        'related_id' => $invoice->id,
                        'notes' => (string) ($payload['notes'] ?? ('Automatique: workflow '.$workflow->id)),
                    ]);
                    WorkflowLog::query()->create([
                        'account_id' => $workflow->account_id,
                        'team_id' => $workflow->team_id,
                        'workflow_id' => $workflow->id,
                        'status' => 'ok',
                        'message' => 'Follow-up activity created',
                        'meta' => ['invoice_id' => $invoice->id],
                    ]);
                    $results[] = ['type' => 'create_activity', 'status' => 'executed'];
                } catch (\Throwable $e) {
                    WorkflowLog::query()->create([
                        'account_id' => $workflow->account_id,
                        'team_id' => $workflow->team_id,
                        'workflow_id' => $workflow->id,
                        'status' => 'error',
                        'message' => 'Failed to create activity: '.$e->getMessage(),
                        'meta' => ['invoice_id' => $invoice->id],
                    ]);
                    $results[] = ['type' => 'create_activity', 'status' => 'error', 'reason' => $e->getMessage()];
                }
            }

            if ($type === 'update_entity_field') {
                $entity = strtolower((string) ($payload['entity'] ?? 'invoice'));
                $field = (string) ($payload['field'] ?? '');
                $value = $payload['value'] ?? null;
                $allowedFields = ['status', 'notes', 'due_date'];

                if ($entity !== 'invoice' || $field === '' || ! in_array($field, $allowedFields, true)) {
                    $results[] = ['type' => 'update_entity_field', 'status' => 'skipped', 'reason' => 'invalid_target'];
                    continue;
                }

                try {
                    $invoice->forceFill([$field => $value])->save();
                    WorkflowLog::query()->create([
                        'account_id' => $workflow->account_id,
                        'team_id' => $workflow->team_id,
                        'workflow_id' => $workflow->id,
                        'status' => 'ok',
                        'message' => 'Invoice field updated',
                        'meta' => ['invoice_id' => $invoice->id, 'field' => $field],
                    ]);
                    $results[] = ['type' => 'update_entity_field', 'status' => 'executed'];
                } catch (\Throwable $e) {
                    WorkflowLog::query()->create([
                        'account_id' => $workflow->account_id,
                        'team_id' => $workflow->team_id,
                        'workflow_id' => $workflow->id,
                        'status' => 'error',
                        'message' => 'Failed to update invoice field: '.$e->getMessage(),
                        'meta' => ['invoice_id' => $invoice->id, 'field' => $field],
                    ]);
                    $results[] = ['type' => 'update_entity_field', 'status' => 'error', 'reason' => $e->getMessage()];
                }
            }

            if ($type === 'delay') {
                $minutes = isset($payload['minutes']) && is_numeric($payload['minutes']) ? (int) $payload['minutes'] : 0;
                if ($minutes <= 0) {
                    $results[] = ['type' => 'delay', 'status' => 'skipped', 'reason' => 'invalid_minutes'];
                    continue;
                }
                WorkflowLog::query()->create([
                    'account_id' => $workflow->account_id,
                    'team_id' => $workflow->team_id,
                    'workflow_id' => $workflow->id,
                    'status' => 'ok',
                    'message' => 'Delay action registered',
                    'meta' => ['invoice_id' => $invoice->id, 'minutes' => $minutes],
                ]);
                $results[] = ['type' => 'delay', 'status' => 'executed'];
            }

            if ($type === 'webhook') {
                $url = (string) ($payload['url'] ?? '');
                if ($url === '') {
                    $results[] = ['type' => 'webhook', 'status' => 'skipped', 'reason' => 'missing_url'];
                    continue;
                }

                $method = strtoupper((string) ($payload['method'] ?? 'POST'));
                $headers = is_array($payload['headers'] ?? null) ? (array) $payload['headers'] : [];
                $body = is_array($payload['body'] ?? null)
                    ? (array) $payload['body']
                    : [
                        'invoice_id' => (string) $invoice->id,
                        'workflow_id' => (string) $workflow->id,
                        'action' => 'workflow_webhook',
                    ];
                try {
                    $response = Http::withHeaders($headers)->timeout(8)->send($method, $url, ['json' => $body]);
                    if ($response->successful()) {
                        WorkflowLog::query()->create([
                            'account_id' => $workflow->account_id,
                            'team_id' => $workflow->team_id,
                            'workflow_id' => $workflow->id,
                            'status' => 'ok',
                            'message' => 'Webhook delivered',
                            'meta' => ['invoice_id' => $invoice->id, 'url' => $url, 'status' => $response->status()],
                        ]);
                        $results[] = ['type' => 'webhook', 'status' => 'executed'];
                    } else {
                        WorkflowLog::query()->create([
                            'account_id' => $workflow->account_id,
                            'team_id' => $workflow->team_id,
                            'workflow_id' => $workflow->id,
                            'status' => 'error',
                            'message' => 'Webhook delivery failed',
                            'meta' => ['invoice_id' => $invoice->id, 'url' => $url, 'status' => $response->status()],
                        ]);
                        $results[] = ['type' => 'webhook', 'status' => 'error', 'reason' => 'http_'.$response->status()];
                    }
                } catch (\Throwable $e) {
                    WorkflowLog::query()->create([
                        'account_id' => $workflow->account_id,
                        'team_id' => $workflow->team_id,
                        'workflow_id' => $workflow->id,
                        'status' => 'error',
                        'message' => 'Webhook exception: '.$e->getMessage(),
                        'meta' => ['invoice_id' => $invoice->id, 'url' => $url],
                    ]);
                    $results[] = ['type' => 'webhook', 'status' => 'error', 'reason' => $e->getMessage()];
                }
            }
        }

        return $results;
    }
}
