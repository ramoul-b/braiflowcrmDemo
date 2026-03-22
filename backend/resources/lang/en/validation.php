<?php

return [
    'custom' => [
        'email' => [
            'required_without' => 'Provide at least an email or a phone number.',
        ],
        'team_id' => [
            'exists' => 'The selected team is invalid.',
        ],
    ],
];

