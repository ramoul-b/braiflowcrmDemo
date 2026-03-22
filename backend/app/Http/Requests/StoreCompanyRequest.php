<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @OA\Schema(
 *     schema="StoreCompanyRequest",
 *     required={"name"},
 *     @OA\Property(property="name", type="string", maxLength=200),
 *     @OA\Property(property="domain", type="string"),
 *     @OA\Property(property="website", type="string"),
 *     @OA\Property(property="sector", type="string"),
 *     @OA\Property(property="notes", type="string"),
 *     @OA\Property(property="custom_fields", type="object"),
 *     @OA\Property(property="it_vat_number", type="string", description="P.IVA (11 chiffres)"),
 *     @OA\Property(property="it_tax_code", type="string", description="Codice Fiscale (16)"),
 *     @OA\Property(property="it_pec_email", type="string", description="Email PEC"),
 *     @OA\Property(property="it_sdi_code", type="string", description="Codice destinatario SDI (7)"),
 *     @OA\Property(property="it_regime", type="string"),
 *     @OA\Property(property="it_split_payment", type="boolean"),
 *     @OA\Property(property="it_reverse_charge", type="boolean"),
 *     @OA\Property(property="it_bollo_auto", type="boolean")
 *     ,
 *     @OA\Property(property="fr_vat_number", type="string", description="TVA intracom FR"),
 *     @OA\Property(property="siren", type="string", description="SIREN (9)"),
 *     @OA\Property(property="siret", type="string", description="SIRET (14)"),
 *     @OA\Property(property="rcs_city", type="string", description="Ville du RCS"),
 *     @OA\Property(property="ape", type="string", description="Code APE (ex: 6201Z)")
 * )
 */
class StoreCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'domain' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'sector' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string'],
            'custom_fields' => ['nullable', 'array'],
            // Italy pack fields (optional)
            'it_vat_number' => ['nullable', new \App\Rules\ItVatNumber],
            // Italy: legal entities may have an 11-digit codice fiscale (often same as P.IVA),
            // while individuals typically have a 16-char alphanumeric codice fiscale.
            'it_tax_code' => ['nullable', 'string', 'regex:/^(?:\d{11}|[A-Z0-9]{16})$/i'],
            'it_pec_email' => ['nullable', 'email', 'max:255'],
            'it_sdi_code' => ['nullable', 'string', 'size:7', 'regex:/^[A-Z0-9]{7}$/i'],
            'it_regime' => ['nullable', 'string', 'max:50'],
            'it_split_payment' => ['sometimes', 'boolean'],
            'it_reverse_charge' => ['sometimes', 'boolean'],
            'it_bollo_auto' => ['sometimes', 'boolean'],
            // France pack fields (optional)
            'fr_vat_number' => ['nullable', 'string', 'max:32', 'regex:/^FR[A-Z0-9]{2}[0-9]{9}$/i'],
            'siren' => ['nullable', 'string', 'regex:/^\d{9}$/'],
            'siret' => ['nullable', 'string', 'regex:/^\d{14}$/'],
            'rcs_city' => ['nullable', 'string', 'max:120'],
            'ape' => ['nullable', 'string', 'regex:/^\d{4}[A-Za-z]$/'],
        ];
    }
}
