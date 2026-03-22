<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @OA\Schema(
 *   schema="MoveDealRequest",
 *   required={"stage_id"},
 *   @OA\Property(property="stage_id", type="string", example="01STG222..."),
 *   @OA\Property(property="position", type="integer", example=0)
 * )
 */
class MoveDealRequest extends FormRequest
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
            'stage_id' => ['required', 'ulid', 'exists:stages,id'],
            'position' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
