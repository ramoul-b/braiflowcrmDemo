<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    /**
     * @return array<string,mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sequence_number' => (int) $this->sequence_number,
            'status' => $this->status,
            'issue_date' => optional($this->issue_date)->format('Y-m-d'),
            'due_date' => optional($this->due_date)->format('Y-m-d'),
            'currency' => $this->currency,
            'total_ht' => (float) $this->total_ht,
            'total_ttc' => (float) $this->total_ttc,
            'balance_due' => (float) $this->balance_due,
            'quote_id' => $this->quote_id,
            'pdf_path' => $this->pdf_path,
            'owner' => $this->whenLoaded('owner', fn () => ['id' => $this->owner->id, 'name' => $this->owner->name]),
            'team' => $this->whenLoaded('team', fn () => ['id' => $this->team->id, 'name' => $this->team->name]),
            // Prefer direct links if present; fallback to quote relations
            'company' => $this->whenLoaded('company', function () {
                if ($this->company) return ['id' => $this->company->id, 'name' => $this->company->name];
                if ($this->relationLoaded('quote') && $this->quote?->relationLoaded('company') && $this->quote?->company) {
                    return ['id' => $this->quote->company->id, 'name' => $this->quote->company->name];
                }
                return null;
            }),
            'contact' => $this->whenLoaded('contact', function () {
                if ($this->contact) {
                    $nm = trim(($this->contact->first_name ?? '').' '.($this->contact->last_name ?? ''));
                    return ['id' => $this->contact->id, 'name' => $nm !== '' ? $nm : (string) $this->contact->id];
                }
                if ($this->relationLoaded('quote') && $this->quote?->relationLoaded('contact') && $this->quote?->contact) {
                    $name = trim(($this->quote->contact->first_name ?? '') . ' ' . ($this->quote->contact->last_name ?? ''));
                    return ['id' => $this->quote->contact->id, 'name' => $name !== '' ? $name : (string) $this->quote->contact->id];
                }
                return null;
            }),
            'notes' => $this->notes,
            'billing_json' => $this->billing_json,
            'shipping_json' => $this->shipping_json,
            'lines' => $this->whenLoaded('lines', function () {
                return InvoiceLineResource::collection($this->lines);
            }),
            'payments' => $this->whenLoaded('payments', function () {
                return $this->payments->map(function ($p) {
                    return [
                        'id' => $p->id,
                        'amount' => (float) $p->amount,
                        'method' => $p->method,
                        'paid_at' => optional($p->paid_at)->format('Y-m-d'),
                        'notes' => $p->notes,
                    ];
                })->values();
            }),
            'credit_notes' => $this->whenLoaded('creditNotes', function () {
                return $this->creditNotes->map(function ($c) {
                    return [
                        'id' => $c->id,
                        'number' => (string) $c->sequence_number,
                        'currency' => $c->currency,
                        'total' => (float) $c->total,
                        'reason' => $c->reason,
                        'status' => $c->status,
                    ];
                })->values();
            }),
            'created_at' => optional($this->created_at)->toISOString(),
            'updated_at' => optional($this->updated_at)->toISOString(),
        ];
    }
}
