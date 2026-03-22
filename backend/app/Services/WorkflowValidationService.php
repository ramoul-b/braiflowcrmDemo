<?php

namespace App\Services;

use App\Models\User;

class WorkflowValidationService
{
    private const CONDITION_OPERATORS = ['eq', 'neq', 'gt', 'lt', 'contains'];

    /**
     * @param array<string, mixed>|null $definition
     * @return array<int, array{path:string,code:string,message:string}>
     */
    public function validateDefinition(?array $definition, ?string $type = null, ?User $user = null): array
    {
        $errors = [];
        if ($definition === null) {
            if ($type !== 'invoice_due_reminders') {
                $errors[] = $this->err('definition_json', 'REQUIRED', 'Definition is required.');
            }
            return $errors;
        }

        $trigger = $definition['trigger'] ?? null;
        $conditions = $definition['conditions'] ?? null;
        $actions = $definition['actions'] ?? null;

        if ($type === 'invoice_due_reminders' && $trigger === null) {
            if ($conditions !== null) {
                if (! is_array($conditions)) {
                    $errors[] = $this->err('conditions', 'INVALID', 'Conditions must be an object.');
                } else {
                    $this->validateConditions($conditions, 'conditions', $errors);
                }
            }

            if (is_array($actions) && array_is_list($actions)) {
                $this->validateActions($actions, $errors, $user, $type);
            } else {
                $this->validateLegacyInvoiceReminder($definition, $errors);
            }

            return $errors;
        }

        if ($trigger === null && $conditions === null && $this->isLegacyInvoiceDefinition($definition, $type, $actions)) {
            $this->validateLegacyInvoiceReminder($definition, $errors);
            return $errors;
        }
        if ($trigger === null && $conditions === null && $actions === null) {
            $errors[] = $this->err('definition_json', 'INVALID', 'Missing trigger/conditions/actions.');
            return $errors;
        }

        if ($trigger === null || ! is_array($trigger)) {
            $errors[] = $this->err('trigger', 'REQUIRED', 'Trigger is required.');
        } else {
            $this->validateTrigger($trigger, $errors);
        }

        if ($conditions !== null) {
            if (! is_array($conditions)) {
                $errors[] = $this->err('conditions', 'INVALID', 'Conditions must be an object.');
            } else {
                $this->validateConditions($conditions, 'conditions', $errors);
            }
        }

        if ($actions === null) {
            $errors[] = $this->err('actions', 'REQUIRED', 'At least one action is required.');
        } elseif (! is_array($actions)) {
            $errors[] = $this->err('actions', 'INVALID', 'Actions must be an array.');
        } else {
            $this->validateActions($actions, $errors, $user, $type);
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $definition
     * @param array<int, array{path:string,code:string,message:string}> $errors
     */
    private function validateLegacyInvoiceReminder(array $definition, array &$errors): void
    {
        $days = $definition['days'] ?? null;
        if ($days !== null && ! is_array($days)) {
            $errors[] = $this->err('definition_json.days', 'INVALID', 'days must be an array of numbers.');
        }
        $email = $definition['email'] ?? null;
        if ($email !== null && ! is_array($email)) {
            $errors[] = $this->err('definition_json.email', 'INVALID', 'email config must be an object.');
        }
    }

    private function isLegacyInvoiceDefinition(array $definition, ?string $type, mixed $actions): bool
    {
        if ($type !== 'invoice_due_reminders') {
            return false;
        }

        $hasLegacyKeys = array_key_exists('days', $definition) || array_key_exists('email', $definition);
        if ($hasLegacyKeys) {
            return true;
        }

        if (is_array($actions) && ! array_is_list($actions)) {
            $keys = array_keys($actions);
            return (bool) array_intersect($keys, ['email', 'activity']);
        }

        return false;
    }

    /**
     * @param array<string, mixed> $trigger
     * @param array<int, array{path:string,code:string,message:string}> $errors
     */
    private function validateTrigger(array $trigger, array &$errors): void
    {
        $type = (string) ($trigger['type'] ?? '');
        if ($type === '') {
            $errors[] = $this->err('trigger.type', 'REQUIRED', 'Trigger type is required.');
            return;
        }
        if (! in_array($type, ['event', 'time', 'webhook'], true)) {
            $errors[] = $this->err('trigger.type', 'INVALID', 'Trigger type is invalid.');
        }

        if ($type === 'event') {
            $entity = (string) ($trigger['entity'] ?? '');
            $event = (string) ($trigger['event'] ?? '');
            if ($entity === '') {
                $errors[] = $this->err('trigger.entity', 'REQUIRED', 'Entity is required.');
            }
            if ($event === '') {
                $errors[] = $this->err('trigger.event', 'REQUIRED', 'Event is required.');
            }
            if ($event === 'updated') {
                $watch = $trigger['watch'] ?? null;
                if (! is_array($watch) || empty($watch)) {
                    $errors[] = $this->err('trigger.watch', 'REQUIRED', 'Watch fields are required for update events.');
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $conditions
     * @param string $path
     * @param array<int, array{path:string,code:string,message:string}> $errors
     */
    private function validateConditions(array $conditions, string $path, array &$errors): void
    {
        $operator = (string) ($conditions['operator'] ?? '');
        if ($operator === '' || ! in_array($operator, ['AND', 'OR'], true)) {
            $errors[] = $this->err($path.'.operator', 'INVALID', 'Operator must be AND or OR.');
        }
        $rules = $conditions['rules'] ?? null;
        if (! is_array($rules) || empty($rules)) {
            $errors[] = $this->err($path.'.rules', 'REQUIRED', 'At least one rule is required.');
            return;
        }
        foreach ($rules as $idx => $rule) {
            $rulePath = $path.'.rules['.$idx.']';
            if (! is_array($rule)) {
                $errors[] = $this->err($rulePath, 'INVALID', 'Rule must be an object.');
                continue;
            }
            if (array_key_exists('operator', $rule)) {
                $this->validateConditions($rule, $rulePath, $errors);
                continue;
            }
            $field = (string) ($rule['field'] ?? '');
            $op = (string) ($rule['op'] ?? '');
            if ($field === '') {
                $errors[] = $this->err($rulePath.'.field', 'REQUIRED', 'Field is required.');
            }
            if ($op === '') {
                $errors[] = $this->err($rulePath.'.op', 'REQUIRED', 'Operator is required.');
            } elseif (! in_array($op, self::CONDITION_OPERATORS, true)) {
                $errors[] = $this->err($rulePath.'.op', 'INVALID', 'Operator must be one of: eq, neq, gt, lt, contains.');
            }
        }
    }

    /**
     * @param array<int, mixed> $actions
     * @param array<int, array{path:string,code:string,message:string}> $errors
     */
    private function validateActions(array $actions, array &$errors, ?User $user = null, ?string $workflowType = null): void
    {
        if (empty($actions)) {
            $errors[] = $this->err('actions', 'REQUIRED', 'At least one action is required.');
            return;
        }
        foreach ($actions as $idx => $action) {
            $path = 'actions['.$idx.']';
            if (! is_array($action)) {
                $errors[] = $this->err($path, 'INVALID', 'Action must be an object.');
                continue;
            }
            $type = (string) ($action['type'] ?? '');
            if ($type === '') {
                $errors[] = $this->err($path.'.type', 'REQUIRED', 'Action type is required.');
                continue;
            }
            $payload = $action['payload'] ?? null;
            if (! is_array($payload)) {
                $errors[] = $this->err($path.'.payload', 'REQUIRED', 'Action payload is required.');
                continue;
            }

            switch ($type) {
                case 'create_activity':
                case 'create_task':
                    if ($workflowType !== 'invoice_due_reminders' && empty($payload['title'])) {
                        $errors[] = $this->err($path.'.payload.title', 'REQUIRED', 'Title is required.');
                    }
                    break;
                case 'send_email':
                    if ($workflowType !== 'invoice_due_reminders' && empty($payload['template_id']) && empty($payload['body'])) {
                        $errors[] = $this->err($path.'.payload.template_id', 'REQUIRED', 'template_id or body is required.');
                    }
                    if ($workflowType !== 'invoice_due_reminders' && empty($payload['to'])) {
                        $errors[] = $this->err($path.'.payload.to', 'REQUIRED', 'Recipient is required.');
                    }
                    break;
                case 'delay':
                    if (! isset($payload['minutes']) || ! is_numeric($payload['minutes'])) {
                        $errors[] = $this->err($path.'.payload.minutes', 'REQUIRED', 'minutes is required.');
                    }
                    break;
                case 'update_entity_field':
                    if (empty($payload['entity'])) {
                        $errors[] = $this->err($path.'.payload.entity', 'REQUIRED', 'entity is required.');
                    }
                    if (empty($payload['field'])) {
                        $errors[] = $this->err($path.'.payload.field', 'REQUIRED', 'field is required.');
                    }
                    if (! array_key_exists('value', $payload)) {
                        $errors[] = $this->err($path.'.payload.value', 'REQUIRED', 'value is required.');
                    }
                    break;
                case 'webhook':
                    if (empty($payload['url'])) {
                        $errors[] = $this->err($path.'.payload.url', 'REQUIRED', 'url is required.');
                    }
                    if (empty($payload['method'])) {
                        $errors[] = $this->err($path.'.payload.method', 'REQUIRED', 'method is required.');
                    }
                    if (! empty($payload['url']) && ! $this->isAllowedWebhookUrl((string) $payload['url'])) {
                        $errors[] = $this->err($path.'.payload.url', 'FORBIDDEN', 'Webhook URL is not allowed.');
                    }
                    break;
                default:
                    $errors[] = $this->err($path.'.type', 'INVALID', 'Unknown action type.');
            }

            if ($user && ! ($user->can('workflow.edit') || $user->can('workflows.update'))) {
                $errors[] = $this->err($path, 'FORBIDDEN', 'Not allowed to configure actions.');
            }
        }
    }

    private function isAllowedWebhookUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (! $parts || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }
        if (! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return false;
        }

        $host = strtolower((string) $parts['host']);
        if ($host === 'localhost' || str_ends_with($host, '.local')) {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if ($this->isPrivateIp($host)) {
                return false;
            }
        }

        $allowlist = array_filter(array_map('trim', explode(',', (string) config('workflows.webhook_allowlist', ''))));
        if (empty($allowlist)) {
            return true;
        }

        foreach ($allowlist as $allowed) {
            $allowed = strtolower($allowed);
            if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                return true;
            }
        }

        return false;
    }

    private function isPrivateIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return true;
        }
        return false;
    }

    /**
     * @return array{path:string,code:string,message:string}
     */
    private function err(string $path, string $code, string $message): array
    {
        return ['path' => $path, 'code' => $code, 'message' => $message];
    }
}
