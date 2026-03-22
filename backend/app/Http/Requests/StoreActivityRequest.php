<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * @OA\Schema(
 *   schema="StoreActivityRequest",
 *   required={"type","subject"},
 *   @OA\Property(property="type", type="string", enum={"task","call","email"}, example="task"),
 *   @OA\Property(property="subject", type="string", example="Call back client"),
 *   @OA\Property(property="due_at", type="string", format="date-time", example="2025-10-20T10:00:00Z"),
 *   @OA\Property(property="owner_id", type="integer", example=3),
 *   @OA\Property(property="team_id", type="string", example="01TEAM..."),
 *   @OA\Property(property="related_type", type="string", example="deals"),
 *   @OA\Property(property="related_id", type="string", example="01DEA..."),
 *   @OA\Property(property="notes", type="string", example="Important client")
 * )
 */
class StoreActivityRequest extends FormRequest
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
            'type' => ['required', 'in:task,call,email'],
            'subject' => ['required', 'string', 'max:180'],
            'due_at' => ['nullable', 'date'],
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'team_id' => ['nullable', 'ulid', 'exists:teams,id'],
            'related_type' => ['nullable', 'string', 'max:120'],
            'related_id' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
