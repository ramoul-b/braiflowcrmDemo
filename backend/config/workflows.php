<?php

return [
    'webhook_allowlist' => env('WORKFLOW_WEBHOOK_ALLOWLIST', ''),
    'rate_limit' => [
        'max_attempts' => (int) env('WORKFLOW_RATE_LIMIT', 30),
        'decay_seconds' => (int) env('WORKFLOW_RATE_DECAY', 60),
    ],
    'templates' => [
        [
            'id' => 'invoice_reminder',
            'name' => 'Invoice reminder',
            'description' => 'Follow up before/after due date.',
            'category' => 'Finance',
            'tags' => ['invoice', 'reminder'],
            'type' => 'invoice_due_reminders',
            'definition_json' => [
                'days' => [-3, 3, 15],
                'actions' => [
                    'email' => true,
                    'activity' => true,
                ],
                'email' => [
                    'subject' => 'Invoice reminder',
                    'body' => 'Hello, this is a reminder for your invoice. Please review and settle at your earliest convenience.',
                ],
            ],
        ],
        [
            'id' => 'blank',
            'name' => 'Blank workflow',
            'description' => 'Start from scratch with safe defaults.',
            'category' => 'General',
            'tags' => ['blank'],
            'type' => 'invoice_due_reminders',
            'definition_json' => [
                'days' => [-3, 3, 15],
                'actions' => [
                    'email' => true,
                    'activity' => false,
                ],
            ],
        ],
    ],
];
