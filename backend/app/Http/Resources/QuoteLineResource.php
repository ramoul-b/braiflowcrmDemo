<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuoteLineResource extends JsonResource
{
    /**
     * @return array<string,mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'name' => $this->whenLoaded('product', function () {
                if (! $this->product) {
                    return null;
                }
                $sku = (string) ($this->product->sku ?? '');
                $name = (string) ($this->product->name ?? '');
                if ($sku !== '' && $name !== '') {
                    return $sku.' — '.$name;
                }
                return $sku !== '' ? $sku : ($name !== '' ? $name : null);
            }),
            'description' => $this->description,
            'quantity' => (float) $this->quantity,
            'unit_price' => (float) $this->unit_price,
            'discount_type' => $this->discount_type,
            'discount_value' => (float) $this->discount_value,
            'tax_id' => $this->tax_id,
            'tax_rate_cache' => (float) $this->tax_rate_cache,
            'line_total' => (float) $this->line_total,
            'position' => (int) $this->position,
            'created_at' => optional($this->created_at)->toISOString(),
            'updated_at' => optional($this->updated_at)->toISOString(),
        ];
    }
}
