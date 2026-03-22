<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @OA\Schema(
 *     schema="StoreDealRequest",
 *     required={"name","pipeline_id","stage_id","amount","currency"},
 *     @OA\Property(property="name", type="string", example="Demo Deal"),
 *     @OA\Property(property="pipeline_id", type="string", example="01PIP111..."),
 *     @OA\Property(property="stage_id", type="string", example="01STG111..."),
 *     @OA\Property(property="amount", type="number", format="float", example=1000),
 *     @OA\Property(property="currency", type="string", example="EUR"),
 *     @OA\Property(property="team_id", type="string", example="01TEAM..."),
 *     @OA\Property(property="owner_id", type="integer", example=3),
 *     @OA\Property(property="company_id", type="string", example="01COMP..."),
 *     @OA\Property(property="contact_id", type="string", example="01CONT..."),
 *     @OA\Property(property="status", type="string", example="open"),
 *     @OA\Property(property="position", type="integer", example=0),
 *     @OA\Property(property="custom_json", type="object", example={"source":"inbound"})
 * )
 */
class StoreDealRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:180'],
            'pipeline_id' => ['required', 'ulid', 'exists:pipelines,id'],
            'stage_id' => ['required', 'ulid', 'exists:stages,id'],
            'team_id' => ['nullable', 'ulid', 'exists:teams,id'],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'company_id' => ['nullable', 'ulid', 'exists:companies,id'],
            'contact_id' => ['nullable', 'ulid', 'exists:contacts,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'status' => ['nullable', 'string', 'max:60'],
            'position' => ['nullable', 'integer', 'min:0'],
            'custom_json' => ['nullable', 'array'],
        ];
    }
}
