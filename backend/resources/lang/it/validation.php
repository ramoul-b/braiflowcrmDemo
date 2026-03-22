<?php

return [
    'custom' => [
        'email' => [
            'required_without' => 'Fornire almeno un’e-mail o un numero di telefono.',
        ],
        'team_id' => [
            'exists' => 'Il team selezionato non è valido.',
        ],
    ],
];

