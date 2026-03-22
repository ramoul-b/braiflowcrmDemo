<?php

return [
    'contacts' => [
        'retrieved' => 'Contatti recuperati con successo',
        'created' => 'Contatto creato con successo',
        'updated' => 'Contatto aggiornato con successo',
        'unable_to_retrieve' => 'Impossibile recuperare i contatti',
        'unable_to_create' => 'Impossibile creare il contatto',
        'unable_to_update' => 'Impossibile aggiornare il contatto',
        'unable_to_delete' => 'Impossibile eliminare il contatto',
        'duplicate' => 'Un contatto con gli stessi :fields esiste già.',
    ],
    'leads' => [
        'retrieved' => 'Lead recuperati con successo',
        'created' => 'Lead creato con successo',
        'updated' => 'Lead aggiornato con successo',
        'unable_to_retrieve' => 'Impossibile recuperare i lead',
        'unable_to_create' => 'Impossibile creare il lead',
        'unable_to_update' => 'Impossibile aggiornare il lead',
        'unable_to_delete' => 'Impossibile eliminare il lead',
    ],
    'companies' => [
        'retrieved' => 'Aziende recuperate con successo',
        'created' => 'Azienda creata con successo',
        'updated' => 'Azienda aggiornata con successo',
        'unable_to_retrieve' => 'Impossibile recuperare le aziende',
        'duplicate_domain' => "Esiste già un'azienda con lo stesso dominio.",
        'contact_linked' => 'Contatto collegato all’azienda',
        'contact_unlinked' => 'Contatto scollegato dall’azienda',
    ],
    'products' => [
        'retrieved' => 'Prodotti recuperati con successo',
        'created' => 'Importazione prodotti completata',
        'unable_to_retrieve' => 'Impossibile recuperare i prodotti per l’importazione',
    ],
    'profile' => [
        'retrieved' => 'Profilo recuperato con successo',
    ],
    'validation' => [
        'at_least_email_or_phone' => 'Fornisci almeno un indirizzo email o un numero di telefono.',
        'invalid_team' => 'Il team selezionato non è valido.',
        'invalid_owner' => 'Il proprietario selezionato non è valido.',
        'invalid_user' => "L’utente selezionato non è valido.",
    ],
    'auth' => [
        'email_not_verified' => 'Il tuo indirizzo email non è verificato.',
        'authenticated' => 'Autenticato con successo',
        'unable_to_authenticate' => "Impossibile autenticare l’utente",
        'logged_out' => 'Disconnesso con successo',
        'unable_to_logout' => 'Impossibile disconnettersi',
        'tenant_registered' => 'Tenant registrato con successo',
        'unable_to_register_tenant' => 'Impossibile registrare il tenant',
        'email_already_verified' => 'Email già verificata',
        'verification_link_sent' => 'Link di verifica inviato',
        'unable_to_send_verification_email' => "Impossibile inviare l’email di verifica",
        'email_verified' => 'Email verificata con successo',
        'unable_to_verify_email' => "Impossibile verificare l’email",
        'unable_to_reset_password' => 'Impossibile reimpostare la password',
        'unable_to_send_reset_link' => 'Impossibile inviare il link di reimpostazione',
    ],
    'teams' => [
        'retrieved' => 'Team recuperati con successo',
        'created' => 'Team creato con successo',
        'updated' => 'Team aggiornato con successo',
        'deleted' => 'Team eliminato con successo',
        'member_moved' => 'Membro assegnato con successo',
    ],
    'team' => [
        'retrieved' => 'Team recuperato con successo',
    ],
    'search' => [
        'query_required' => 'La query non può essere vuota',
        'results' => 'Risultati della ricerca',
    ],
    'api' => [
        'json_only' => 'Questo endpoint supporta solo payload JSON.',
    ],
];
