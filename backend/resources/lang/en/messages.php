<?php

return [
    'contacts' => [
        'retrieved' => 'Contacts retrieved successfully',
        'created' => 'Contact created successfully',
        'updated' => 'Contact updated successfully',
        'unable_to_retrieve' => 'Unable to retrieve contacts',
        'unable_to_create' => 'Unable to create contact',
        'unable_to_update' => 'Unable to update contact',
        'unable_to_delete' => 'Unable to delete contact',
        'duplicate' => 'A contact with the same :fields already exists.',
    ],
    'leads' => [
        'retrieved' => 'Leads retrieved successfully',
        'created' => 'Lead created successfully',
        'updated' => 'Lead updated successfully',
        'unable_to_retrieve' => 'Unable to retrieve leads',
        'unable_to_create' => 'Unable to create lead',
        'unable_to_update' => 'Unable to update lead',
        'unable_to_delete' => 'Unable to delete lead',
    ],
    'companies' => [
        'retrieved' => 'Companies retrieved successfully',
        'created' => 'Company created successfully',
        'updated' => 'Company updated successfully',
        'unable_to_retrieve' => 'Unable to retrieve companies',
        'duplicate_domain' => 'A company with the same domain already exists.',
        'contact_linked' => 'Contact linked to company',
        'contact_unlinked' => 'Contact unlinked from company',
    ],
    'products' => [
        'retrieved' => 'Products retrieved successfully',
        'created' => 'Product import summary',
        'unable_to_retrieve' => 'Unable to retrieve products for import',
    ],
    'profile' => [
        'retrieved' => 'Profile retrieved successfully',
    ],
    'validation' => [
        'at_least_email_or_phone' => 'Provide at least an email or a phone number.',
        'invalid_team' => 'The selected team is invalid.',
        'invalid_owner' => 'The selected owner is invalid.',
        'invalid_user' => 'The selected user is invalid.',
    ],
    'auth' => [
        'email_not_verified' => 'Your email address is not verified.',
        'authenticated' => 'Authenticated successfully',
        'unable_to_authenticate' => 'Unable to authenticate user',
        'logged_out' => 'Logged out successfully',
        'unable_to_logout' => 'Unable to logout',
        'tenant_registered' => 'Tenant registered successfully',
        'unable_to_register_tenant' => 'Unable to register tenant',
        'email_already_verified' => 'Email already verified',
        'verification_link_sent' => 'Verification link sent',
        'unable_to_send_verification_email' => 'Unable to send verification email',
        'email_verified' => 'Email verified successfully',
        'unable_to_verify_email' => 'Unable to verify email',
        'unable_to_reset_password' => 'Unable to reset password',
        'unable_to_send_reset_link' => 'Unable to send reset link',
    ],
    'teams' => [
        'retrieved' => 'Teams retrieved successfully',
        'created' => 'Team created successfully',
        'updated' => 'Team updated successfully',
        'deleted' => 'Team deleted successfully',
        'member_moved' => 'Member moved successfully',
    ],
    'team' => [
        'retrieved' => 'Team retrieved successfully',
    ],
    'search' => [
        'query_required' => 'Query cannot be empty',
        'results' => 'Search results',
    ],
    'api' => [
        'json_only' => 'This endpoint only supports JSON payloads.',
    ],
];
