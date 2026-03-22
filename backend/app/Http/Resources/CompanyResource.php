<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'owner_id' => $this->owner_id,
            'team_id' => $this->team_id,
            'domain' => $this->domain,
            'website' => $this->website,
            'sector' => $this->sector,
            'city' => $this->city,
            'region' => $this->region,
            'country' => $this->country,
            'custom_fields' => $this->custom_fields,
            // Italy pack fields
            'it_vat_number' => $this->it_vat_number,
            'it_tax_code' => $this->it_tax_code,
            'it_pec_email' => $this->it_pec_email,
            'it_sdi_code' => $this->it_sdi_code,
            'it_regime' => $this->it_regime,
            'it_split_payment' => (bool) $this->it_split_payment,
            'it_reverse_charge' => (bool) $this->it_reverse_charge,
            'it_bollo_auto' => (bool) $this->it_bollo_auto,
            // France pack fields
            'fr_vat_number' => $this->fr_vat_number,
            'siren' => $this->siren,
            'siret' => $this->siret,
            'rcs_city' => $this->rcs_city,
            'ape' => $this->ape,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
