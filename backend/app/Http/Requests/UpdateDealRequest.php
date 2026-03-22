<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @OA\Schema(
 *     schema="UpdateDealRequest",
 *     @OA\Property(property="name", type="string", example="Updated Deal"),
 *     @OA\Property(property="stage_id", type="string", example="01STG222..."),
 *     @OA\Property(property="amount", type="number", format="float", example=1250),
 *     @OA\Property(property="currency", type="string", example="EUR"),
 *     @OA\Property(property="status", type="string", example="open"),
 *     @OA\Property(property="position", type="integer", example=1),
 *     @OA\Property(property="custom_json", type="object", example={"note":"priority"})
 * )
 */
class UpdateDealRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string,mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:180'],
            'stage_id' => ['sometimes', 'required', 'ulid', 'exists:stages,id'],
            'team_id' => ['nullable', 'ulid', 'exists:teams,id'],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'company_id' => ['nullable', 'ulid', 'exists:companies,id'],
            'contact_id' => ['nullable', 'ulid', 'exists:contacts,id'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'status' => ['nullable', 'string', 'max:60'],
            'position' => ['nullable', 'integer', 'min:0'],
            'custom_json' => ['nullable', 'array'],
        ];
    }
}
