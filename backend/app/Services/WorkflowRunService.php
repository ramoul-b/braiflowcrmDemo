<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Workflow;
use App\Models\WorkflowRun;
use App\Models\WorkflowRunItem;

class WorkflowRunService
{
    public function __construct(private readonly WorkflowEngine $engine)
    {
    }

    /**
     * @param array{mode?:string,limit?:int,triggered_by_type?:string,triggered_by_id?:string} $options
     * @return array<string, mixed>
     */
    public function runTest(Workflow $workflow, array $options = []): array
    {
        $mode = ($options['mode'] ?? 'simulate') === 'execute' ? 'execute' : 'simulate';
        $limit = max(1, min((int) ($options['limit'] ?? 50), 200));
        $maxDurationMs = max(500, min((int) ($options['max_duration_ms'] ?? 5000), 30000));
        $persistRun = $mode === 'execute';

        $started = now();
        $run = null;
        if ($persistRun) {
            $run = WorkflowRun::query()->create([
                'account_id' => $workflow->account_id,
                'team_id' => $workflow->team_id,
                'workflow_id' => $workflow->id,
                'mode' => $mode,
                'status' => 'success',
                'triggered_by_type' => $options['triggered_by_type'] ?? 'user',
                'triggered_by_id' => $options['triggered_by_id'] ?? null,
                'started_at' => $started,
            ]);
        }

        $definition = (array) $workflow->definition_json;
        $items = [];
        $errors = [];

        if ($workflow->type === 'invoice_due_reminders') {
            $days = array_values(array_filter((array) ($definition['days'] ?? [-3, 3, 15]), fn ($v) => is_numeric($v)));
            $candidates = $this->engine->getDueInvoiceCandidates($workflow, $days);
            $candidates = array_slice($candidates, 0, $limit);

            foreach ($candidates as $invoice) {
                if (now()->diffInMilliseconds($started) > $maxDurationMs) {
                    $errors[] = [
                        'code' => 'TIMEOUT',
                        'message' => 'Run duration limit reached.',
                        'path' => 'run',
                    ];
                    break;
                }
                /** @var Invoice $invoice */
                $evaluation = $this->evaluateInvoiceConditions(
                    is_array($definition['conditions'] ?? null) ? $definition['conditions'] : null,
                    $invoice
                );
                $matched = (bool) ($evaluation['matched'] ?? false);

                $actionsResult = $mode === 'execute'
                    ? ($matched ? $this->engine->executeActionsForInvoice($workflow, $invoice, $definition) : [])
                    : ($matched ? $this->simulateActionsForInvoice($workflow, $invoice, $definition) : []);

                $items[] = [
                    'entity_type' => 'invoice',
                    'entity_id' => (string) $invoice->id,
                    'matched' => $matched,
                    'evaluation' => $evaluation['evaluation'] ?? ['operator' => 'AND', 'results' => []],
                    'actions' => $actionsResult,
                    'errors' => [],
                ];
            }
        } else {
            $errors[] = [
                'code' => 'UNSUPPORTED_TYPE',
                'message' => 'Unsupported workflow type.',
                'path' => 'type',
            ];
        }

        $metrics = $this->computeMetrics($items, $errors);
        $status = $metrics['errors'] > 0 ? 'partial' : 'success';

        if ($run) {
            $run->update([
                'status' => $status,
                'candidates_count' => $metrics['candidates'],
                'matched_count' => $metrics['matched'],
                'actions_count' => $metrics['actions_planned'],
                'errors_count' => $metrics['errors'],
                'duration_ms' => (int) max(0, now()->diffInMilliseconds($started)),
                'summary_json' => [
                    'metrics' => $metrics,
                    'errors' => $errors,
                ],
                'finished_at' => now(),
            ]);

            foreach ($items as $item) {
                WorkflowRunItem::query()->create([
                    'run_id' => $run->id,
                    'account_id' => $workflow->account_id,
                    'workflow_id' => $workflow->id,
                    'entity_type' => $item['entity_type'],
                    'entity_id' => $item['entity_id'],
                    'matched' => (bool) ($item['matched'] ?? false),
                    'evaluation_json' => $item['evaluation'] ?? null,
                    'actions_json' => $item['actions'] ?? null,
                    'error_json' => $item['errors'] ?? null,
                ]);
            }
        }

        $metrics['duration_ms'] = (int) max(0, now()->diffInMilliseconds($started));

        return [
            'run_id' => $run?->id,
            'workflow_id' => $workflow->id,
            'mode' => $mode,
            'status' => $status,
            'metrics' => $metrics,
            'items' => $items,
            'errors' => $errors,
        ];
    }

    /**
     * @param array<string,mixed>|null $conditions
     * @return array{matched:bool,evaluation:array<string,mixed>}
     */
    private function evaluateInvoiceConditions(?array $conditions, Invoice $invoice): array
    {
        if ($conditions === null) {
            return [
                'matched' => true,
                'evaluation' => ['operator' => 'AND', 'results' => []],
            ];
        }

        $invoice->loadMissing(['quote.contact', 'company', 'contact', 'owner']);
        $context = $invoice->toArray();

        return $this->evaluateConditionNode($conditions, $context, 'conditions');
    }

    /**
     * @param array<string,mixed> $node
     * @param array<string,mixed> $context
     * @return array{matched:bool,evaluation:array<string,mixed>}
     */
    private function evaluateConditionNode(array $node, array $context, string $path): array
    {
        $operator = strtoupper((string) ($node['operator'] ?? 'AND'));
        if (! in_array($operator, ['AND', 'OR'], true)) {
            return [
                'matched' => false,
                'evaluation' => [
                    'operator' => $operator,
                    'results' => [],
                    'error' => 'invalid_operator',
                    'path' => $path,
                ],
            ];
        }

        $rules = $node['rules'] ?? [];
        if (! is_array($rules) || empty($rules)) {
            return [
                'matched' => false,
                'evaluation' => [
                    'operator' => $operator,
                    'results' => [],
                    'error' => 'missing_rules',
                    'path' => $path,
                ],
            ];
        }

        $results = [];
        $matchStates = [];

        foreach ($rules as $index => $rule) {
            if (! is_array($rule)) {
                $results[] = [
                    'type' => 'rule',
                    'matched' => false,
                    'error' => 'invalid_rule',
                    'path' => $path.'.rules['.$index.']',
                ];
                $matchStates[] = false;
                continue;
            }

            if (array_key_exists('operator', $rule)) {
                $nested = $this->evaluateConditionNode($rule, $context, $path.'.rules['.$index.']');
                $results[] = array_merge(['type' => 'group'], $nested['evaluation'], ['matched' => $nested['matched']]);
                $matchStates[] = $nested['matched'];
                continue;
            }

            $leaf = $this->evaluateConditionLeaf($rule, $context, $path.'.rules['.$index.']');
            $results[] = array_merge(['type' => 'rule'], $leaf['evaluation']);
            $matchStates[] = $leaf['matched'];
        }

        $matched = $operator === 'AND'
            ? ! in_array(false, $matchStates, true)
            : in_array(true, $matchStates, true);

        return [
            'matched' => $matched,
            'evaluation' => [
                'operator' => $operator,
                'results' => $results,
            ],
        ];
    }

    /**
     * @param array<string,mixed> $rule
     * @param array<string,mixed> $context
     * @return array{matched:bool,evaluation:array<string,mixed>}
     */
    private function evaluateConditionLeaf(array $rule, array $context, string $path): array
    {
        $field = (string) ($rule['field'] ?? '');
        $op = strtolower((string) ($rule['op'] ?? ''));
        $expected = $rule['value'] ?? null;
        $actual = $field !== '' ? data_get($context, $field) : null;

        $matched = false;
        $error = null;

        if ($field === '' || $op === '') {
            $error = 'missing_field_or_op';
        } else {
            switch ($op) {
                case 'eq':
                    $matched = $this->valuesEqual($actual, $expected);
                    break;
                case 'neq':
                    $matched = ! $this->valuesEqual($actual, $expected);
                    break;
                case 'gt':
                    $matched = $this->compareValues($actual, $expected) > 0;
                    break;
                case 'lt':
                    $matched = $this->compareValues($actual, $expected) < 0;
                    break;
                case 'contains':
                    $matched = $this->valueContains($actual, $expected);
                    break;
                default:
                    $error = 'invalid_op';
                    break;
            }
        }

        return [
            'matched' => $error ? false : $matched,
            'evaluation' => [
                'path' => $path,
                'field' => $field,
                'op' => $op,
                'expected' => $expected,
                'actual' => $actual,
                'matched' => $error ? false : $matched,
                'error' => $error,
            ],
        ];
    }

    private function valuesEqual(mixed $actual, mixed $expected): bool
    {
        if (is_numeric($actual) && is_numeric($expected)) {
            return (float) $actual === (float) $expected;
        }

        return (string) ($actual ?? '') === (string) ($expected ?? '');
    }

    private function compareValues(mixed $actual, mixed $expected): int
    {
        if (is_numeric($actual) && is_numeric($expected)) {
            return (float) $actual <=> (float) $expected;
        }

        $actualTs = is_string($actual) || $actual instanceof \DateTimeInterface ? strtotime((string) $actual) : false;
        $expectedTs = is_string($expected) || $expected instanceof \DateTimeInterface ? strtotime((string) $expected) : false;
        if ($actualTs !== false && $expectedTs !== false) {
            return $actualTs <=> $expectedTs;
        }

        return strcmp((string) ($actual ?? ''), (string) ($expected ?? ''));
    }

    private function valueContains(mixed $actual, mixed $expected): bool
    {
        if (is_array($actual)) {
            foreach ($actual as $item) {
                if ($this->valuesEqual($item, $expected)) {
                    return true;
                }
            }
            return false;
        }

        return str_contains(
            mb_strtolower((string) ($actual ?? '')),
            mb_strtolower((string) ($expected ?? ''))
        );
    }

    /**
     * @param array{mode?:string,triggered_by_type?:string,triggered_by_id?:string,idempotency_key?:string,retry_of_run_id?:string,retry_of_item_id?:string} $options
     * @return array<string, mixed>
     */
    public function runSingleInvoice(Workflow $workflow, Invoice $invoice, array $options = []): array
    {
        $mode = ($options['mode'] ?? 'execute') === 'simulate' ? 'simulate' : 'execute';
        $started = now();
        $retryMeta = [];
        if (! empty($options['idempotency_key'])) {
            $retryMeta = [
                'idempotency_key' => (string) $options['idempotency_key'],
                'source_run_id' => (string) ($options['retry_of_run_id'] ?? ''),
                'source_item_id' => (string) ($options['retry_of_item_id'] ?? ''),
            ];
        }

        $run = WorkflowRun::query()->create([
            'account_id' => $workflow->account_id,
            'team_id' => $workflow->team_id,
            'workflow_id' => $workflow->id,
            'mode' => $mode,
            'status' => 'success',
            'triggered_by_type' => $options['triggered_by_type'] ?? 'user',
            'triggered_by_id' => $options['triggered_by_id'] ?? null,
            'started_at' => $started,
        ]);

        $definition = (array) $workflow->definition_json;
        $errors = [];

        $actionsResult = $mode === 'execute'
            ? $this->engine->executeActionsForInvoice($workflow, $invoice, $definition)
            : $this->simulateActionsForInvoice($workflow, $invoice, $definition);

        $items = [[
            'entity_type' => 'invoice',
            'entity_id' => (string) $invoice->id,
            'matched' => true,
            'evaluation' => [
                'operator' => 'AND',
                'results' => [],
                'retry' => $retryMeta,
            ],
            'actions' => $actionsResult,
            'errors' => [],
        ]];

        $metrics = $this->computeMetrics($items, $errors);
        $status = $metrics['errors'] > 0 ? 'partial' : 'success';

        $summary = [
            'metrics' => $metrics,
            'errors' => $errors,
        ];
        if (! empty($retryMeta)) {
            $summary['retry'] = $retryMeta;
        }

        $run->update([
            'status' => $status,
            'candidates_count' => $metrics['candidates'],
            'matched_count' => $metrics['matched'],
            'actions_count' => $metrics['actions_planned'],
            'errors_count' => $metrics['errors'],
            'duration_ms' => (int) max(0, now()->diffInMilliseconds($started)),
            'summary_json' => $summary,
            'finished_at' => now(),
        ]);

        foreach ($items as $item) {
            WorkflowRunItem::query()->create([
                'run_id' => $run->id,
                'account_id' => $workflow->account_id,
                'workflow_id' => $workflow->id,
                'entity_type' => $item['entity_type'],
                'entity_id' => $item['entity_id'],
                'matched' => (bool) ($item['matched'] ?? false),
                'evaluation_json' => $item['evaluation'] ?? null,
                'actions_json' => $item['actions'] ?? null,
                'error_json' => $item['errors'] ?? null,
            ]);
        }

        $metrics['duration_ms'] = (int) max(0, now()->diffInMilliseconds($started));

        return [
            'run_id' => $run->id,
            'workflow_id' => $workflow->id,
            'mode' => $mode,
            'status' => $status,
            'metrics' => $metrics,
            'items' => $items,
            'errors' => $errors,
        ];
    }

    /**
     * @return array<int, array{type:string,status:string,reason?:string}>
     */
    private function simulateActionsForInvoice(Workflow $workflow, Invoice $invoice, array $definition): array
    {
        $actions = $this->normalizeInvoiceActions($definition);
        $results = [];

        foreach ($actions as $action) {
            $type = (string) ($action['type'] ?? '');
            $payload = (array) ($action['payload'] ?? []);
            if ($type === 'send_email') {
                $to = $invoice->quote?->contact?->email;
                if (is_string($to) && $to !== '') {
                    $results[] = ['type' => 'send_email', 'status' => 'simulated'];
                } else {
                    $results[] = ['type' => 'send_email', 'status' => 'skipped', 'reason' => 'missing_email'];
                }
            }
            if ($type === 'create_task' || $type === 'create_activity') {
                $results[] = ['type' => $type === 'create_activity' ? 'create_activity' : 'create_task', 'status' => 'simulated'];
            }
            if ($type === 'update_entity_field') {
                $field = (string) ($payload['field'] ?? '');
                if ($field === '') {
                    $results[] = ['type' => 'update_entity_field', 'status' => 'skipped', 'reason' => 'missing_field'];
                } else {
                    $results[] = ['type' => 'update_entity_field', 'status' => 'simulated'];
                }
            }
            if ($type === 'delay') {
                $minutes = isset($payload['minutes']) && is_numeric($payload['minutes']) ? (int) $payload['minutes'] : 0;
                if ($minutes <= 0) {
                    $results[] = ['type' => 'delay', 'status' => 'skipped', 'reason' => 'invalid_minutes'];
                } else {
                    $results[] = ['type' => 'delay', 'status' => 'simulated'];
                }
            }
            if ($type === 'webhook') {
                $url = (string) ($payload['url'] ?? '');
                if ($url === '') {
                    $results[] = ['type' => 'webhook', 'status' => 'skipped', 'reason' => 'missing_url'];
                } else {
                    $results[] = ['type' => 'webhook', 'status' => 'simulated'];
                }
            }
        }

        return $results;
    }

    /**
     * @return array<int, array{type:string,payload?:array<string,mixed>}>
     */
    private function normalizeInvoiceActions(array $definition): array
    {
        $actions = $definition['actions'] ?? null;
        if (is_array($actions) && array_is_list($actions)) {
            return array_values(array_filter($actions, fn ($action) => is_array($action)));
        }

        $legacy = (array) ($actions ?? ['email' => true, 'activity' => true]);
        $list = [];

        if (! empty($legacy['email'])) {
            $list[] = ['type' => 'send_email', 'payload' => (array) ($definition['email'] ?? [])];
        }
        if (! empty($legacy['activity'])) {
            $list[] = ['type' => 'create_task', 'payload' => []];
        }

        return $list;
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @param array<int, array<string, string>> $errors
     * @return array{candidates:int,matched:int,actions_planned:int,actions_executed:int,errors:int,duration_ms:int}
     */
    private function computeMetrics(array $items, array $errors): array
    {
        $candidates = count($items);
        $matched = 0;
        $actionsPlanned = 0;
        $actionsExecuted = 0;
        $errorsCount = count($errors);

        foreach ($items as $item) {
            if (! empty($item['matched'])) {
                $matched++;
            }
            $actions = (array) ($item['actions'] ?? []);
            $actionsPlanned += count($actions);
            foreach ($actions as $action) {
                $status = (string) ($action['status'] ?? '');
                if ($status === 'executed') {
                    $actionsExecuted++;
                }
                if ($status === 'error') {
                    $errorsCount++;
                }
            }
        }

        return [
            'candidates' => $candidates,
            'matched' => $matched,
            'actions_planned' => $actionsPlanned,
            'actions_executed' => $actionsExecuted,
            'errors' => $errorsCount,
            'duration_ms' => 0,
        ];
    }
}
