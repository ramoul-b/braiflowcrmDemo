<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuoteResource extends JsonResource
{
    /**
     * @return array<string,mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'status' => $this->status,
            'issue_date' => optional($this->issue_date)->format('Y-m-d'),
            'due_date' => optional($this->due_date)->format('Y-m-d'),
            'currency' => $this->currency,
            'subtotal' => (float) $this->subtotal,
            'tax_total' => (float) $this->tax_total,
            'total' => (float) $this->total,
            'approval' => (function () {
                $custom = (array) $this->custom_json;
                $approval = (array) ($custom['approval'] ?? []);
                if ($approval === []) {
                    return null;
                }
                return [
                    'required' => (bool) ($approval['required'] ?? false),
                    'status' => (string) ($approval['status'] ?? 'not_required'),
                    'total_discount' => isset($approval['total_discount']) ? (float) $approval['total_discount'] : null,
                    'threshold' => isset($approval['threshold']) ? (float) $approval['threshold'] : null,
                ];
            })(),
            'discount' => (function () {
                $custom = (array) $this->custom_json;
                $discount = (array) ($custom['discount'] ?? []);
                if ($discount === []) {
                    return null;
                }
                return [
                    'type' => (string) ($discount['type'] ?? 'amount'),
                    'value' => isset($discount['value']) ? (float) $discount['value'] : 0.0,
                ];
            })(),
            'totals' => [
                'subtotal' => (float) $this->subtotal,
                'tax_total' => (float) $this->tax_total,
                'total' => (float) $this->total,
            ],
            'company_id' => $this->company_id,
            'contact_id' => $this->contact_id,
            'deal_id' => $this->deal_id,
            'pdf_path' => $this->pdf_path,
            'billing_json' => $this->billing_json,
            'shipping_json' => $this->shipping_json,
            'notes' => $this->notes,
            'terms' => $this->terms,
            'owner' => $this->whenLoaded('owner', fn () => ['id' => $this->owner->id, 'name' => $this->owner->name]),
            'team' => $this->whenLoaded('team', fn () => ['id' => $this->team->id, 'name' => $this->team->name]),
            'company' => $this->whenLoaded('company', fn () => ['id' => $this->company->id, 'name' => $this->company->name]),
            'contact' => $this->whenLoaded('contact', function () {
                $name = trim(($this->contact->first_name ?? '') . ' ' . ($this->contact->last_name ?? ''));
                return ['id' => $this->contact->id, 'name' => $name !== '' ? $name : (string) $this->contact->id];
            }),
            // Expose lines only when eager-loaded; avoid calling resolve() on a missing collection
            'lines' => $this->whenLoaded('lines', function () {
                return QuoteLineResource::collection($this->lines);
            }),
            'created_at' => optional($this->created_at)->toISOString(),
            'updated_at' => optional($this->updated_at)->toISOString(),
        ];
    }
}
