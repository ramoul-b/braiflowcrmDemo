<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @OA\Schema(
 *   schema="CreditNote",
 *   @OA\Property(property="id", type="string"),
 *   @OA\Property(property="invoice_id", type="string"),
 *   @OA\Property(property="number", type="string"),
 *   @OA\Property(property="reason", type="string"),
 *   @OA\Property(property="total", type="number", format="float"),
 *   @OA\Property(property="pdf_path", type="string"),
 *   @OA\Property(property="lines", type="array", @OA\Items(ref="#/components/schemas/CreditNoteLine"))
 * )
 *
 * @OA\Schema(
 *   schema="CreditNoteLine",
 *   @OA\Property(property="id", type="string"),
 *   @OA\Property(property="description", type="string"),
 *   @OA\Property(property="qty", type="number", format="float"),
 *   @OA\Property(property="unit_price", type="number", format="float"),
 *   @OA\Property(property="tax_rate", type="number", format="float"),
 *   @OA\Property(property="total", type="number", format="float"),
 *   @OA\Property(property="position", type="integer")
 * )
 */
class CreditNoteResource extends JsonResource
{
    /**
     * @return array<string,mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invoice_id' => $this->invoice_id,
            'number' => $this->number,
            'reason' => $this->reason,
            'total' => (float) $this->total,
            'pdf_path' => $this->pdf_path,
            'lines' => $this->whenLoaded('lines', function () {
                return CreditNoteLineResource::collection($this->lines);
            }),
            'created_at' => optional($this->created_at)->toISOString(),
        ];
    }
}

