<?php

return [
    'contacts' => [
        'retrieved' => 'Contacts récupérés avec succès',
        'created' => 'Contact créé avec succès',
        'updated' => 'Contact mis à jour avec succès',
        'unable_to_retrieve' => 'Impossible de récupérer les contacts',
        'unable_to_create' => 'Impossible de créer le contact',
        'unable_to_update' => 'Impossible de mettre à jour le contact',
        'unable_to_delete' => 'Impossible de supprimer le contact',
        'duplicate' => 'Un contact avec le(s) même(s) :fields existe déjà.',
    ],
    'leads' => [
        'retrieved' => 'Leads récupérés avec succès',
        'created' => 'Lead créé avec succès',
        'updated' => 'Lead mis à jour avec succès',
        'unable_to_retrieve' => 'Impossible de récupérer les leads',
        'unable_to_create' => 'Impossible de créer le lead',
        'unable_to_update' => 'Impossible de mettre à jour le lead',
        'unable_to_delete' => 'Impossible de supprimer le lead',
    ],
    'companies' => [
        'retrieved' => 'Entreprises récupérées avec succès',
        'created' => 'Entreprise créée avec succès',
        'updated' => 'Entreprise mise à jour avec succès',
        'unable_to_retrieve' => 'Impossible de récupérer les entreprises',
        'duplicate_domain' => 'Une entreprise avec le même domaine existe déjà.',
        'contact_linked' => 'Contact lié à l’entreprise',
        'contact_unlinked' => 'Contact dissocié de l’entreprise',
    ],
    'products' => [
        'retrieved' => 'Produits récupérés avec succès',
        'created' => 'Import produits terminé',
        'unable_to_retrieve' => 'Impossible de récupérer les produits pour import',
    ],
    'profile' => [
        'retrieved' => 'Profil récupéré avec succès',
    ],
    'validation' => [
        'at_least_email_or_phone' => 'Fournissez au moins un email ou un numéro de téléphone.',
        'invalid_team' => 'L’équipe sélectionnée est invalide.',
        'invalid_owner' => 'Le propriétaire sélectionné est invalide.',
        'invalid_user' => "L’utilisateur sélectionné est invalide.",
    ],
    'auth' => [
        'email_not_verified' => "Votre adresse e-mail n’est pas vérifiée.",
        'authenticated' => 'Authentifié avec succès',
        'unable_to_authenticate' => "Impossible d’authentifier l’utilisateur",
        'logged_out' => 'Déconnecté avec succès',
        'unable_to_logout' => 'Impossible de se déconnecter',
        'tenant_registered' => 'Tenant enregistré avec succès',
        'unable_to_register_tenant' => 'Impossible d’enregistrer le tenant',
        'email_already_verified' => 'Email déjà vérifié',
        'verification_link_sent' => 'Lien de vérification envoyé',
        'unable_to_send_verification_email' => "Impossible d’envoyer l’email de vérification",
        'email_verified' => 'Email vérifié avec succès',
        'unable_to_verify_email' => "Impossible de vérifier l’email",
        'unable_to_reset_password' => 'Impossible de réinitialiser le mot de passe',
        'unable_to_send_reset_link' => 'Impossible d’envoyer le lien de réinitialisation',
    ],
    'teams' => [
        'retrieved' => 'Équipes récupérées avec succès',
        'created' => 'Équipe créée avec succès',
        'updated' => 'Équipe mise à jour avec succès',
        'deleted' => 'Équipe supprimée avec succès',
        'member_moved' => 'Membre affecté avec succès',
    ],
    'team' => [
        'retrieved' => 'Équipe récupérée avec succès',
    ],
    'search' => [
        'query_required' => 'La requête ne peut pas être vide',
        'results' => 'Résultats de la recherche',
    ],
    'api' => [
        'json_only' => "Cet endpoint n'accepte que des payloads JSON.",
    ],
];
