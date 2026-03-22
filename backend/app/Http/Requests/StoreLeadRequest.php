<?php

namespace App\Http\Requests;

use App\Models\Lead;
use App\Models\Team;
use App\Models\User as LeadOwner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @OA\Schema(
 *     schema="StoreLeadRequest",
 *     required={"name"},
 *     @OA\Property(property="name", type="string", example="New opportunity"),
 *     @OA\Property(property="status", type="string", enum={"new","contacted","qualified","disqualified"}),
 *     @OA\Property(property="source", type="string", example="inbound"),
 *     @OA\Property(property="score", type="integer", minimum=0, maximum=100, example=80),
 *     @OA\Property(property="amount", type="number", format="float", example=12000),
 *     @OA\Property(property="currency", type="string", example="EUR"),
 *     @OA\Property(property="expected_close_date", type="string", format="date"),
 *     @OA\Property(property="team_id", type="string"),
 *     @OA\Property(property="owner_id", type="integer"),
 *     @OA\Property(property="custom_fields", type="object")
 * )
 */
class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:180'],
            'status' => ['nullable', Rule::in(Lead::STATUSES)],
            'source' => ['nullable', 'string', 'max:120'],
            'score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
            'expected_close_date' => ['nullable', 'date'],
            'team_id' => ['nullable', 'ulid', 'exists:teams,id'],
            'owner_id' => ['nullable', 'exists:users,id'],
            'custom_fields' => ['nullable', 'array'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $accountId = $this->user()?->account_id;

            if ($this->filled('team_id')) {
                $team = Team::query()->whereKey($this->input('team_id'))->first();

                if (! $team || $team->account_id !== $accountId) {
                    $validator->errors()->add('team_id', __('messages.validation.invalid_team'));
                }
            }

            if ($this->filled('owner_id')) {
                $owner = LeadOwner::query()->whereKey($this->input('owner_id'))->first();

                if (! $owner || $owner->account_id !== $accountId) {
                    $validator->errors()->add('owner_id', __('messages.validation.invalid_owner'));
                }
            }
        });
    }
}
