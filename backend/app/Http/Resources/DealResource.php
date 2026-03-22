<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DealResource extends JsonResource
{
    /**
     * @return array<string,mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'status' => $this->status,
            'position' => (int) $this->position,
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'pipeline_id' => $this->pipeline_id,
            'stage_id' => $this->stage_id,
            'team' => $this->whenLoaded('team', fn () => ['id' => $this->team->id, 'name' => $this->team->name]),
            'owner' => $this->whenLoaded('owner', fn () => ['id' => $this->owner->id, 'name' => $this->owner->name]),
            'company' => $this->whenLoaded('company', fn () => ['id' => $this->company->id, 'name' => $this->company->name]),
            'contact' => $this->whenLoaded('contact', function () {
                $name = trim(($this->contact->first_name ?? '') . ' ' . ($this->contact->last_name ?? ''));
                return ['id' => $this->contact->id, 'name' => $name !== '' ? $name : (string) $this->contact->id];
            }),
            'company_id' => $this->company_id,
            'contact_id' => $this->contact_id,
            'custom_json' => $this->custom_json,
            'created_at' => optional($this->created_at)->toISOString(),
            'updated_at' => optional($this->updated_at)->toISOString(),
        ];
    }
}
