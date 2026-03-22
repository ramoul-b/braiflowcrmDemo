<?php

return [
    'custom' => [
        'email' => [
            'required_without' => 'Fournissez au moins un email ou un numéro de téléphone.',
        ],
        'team_id' => [
            'exists' => "L’équipe sélectionnée est invalide.",
        ],
    ],
];

