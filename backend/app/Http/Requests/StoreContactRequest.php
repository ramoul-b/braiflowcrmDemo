<?php

namespace App\Http\Requests;

use App\Models\Team;
use App\Models\User as ContactOwner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * @OA\Schema(
 *     schema="StoreContactRequest",
 *     required={"first_name", "last_name"},
 *     @OA\Property(property="first_name", type="string", maxLength=120, example="Ada"),
 *     @OA\Property(property="last_name", type="string", maxLength=120, example="Lovelace"),
 *     @OA\Property(property="email", type="string", format="email", example="ada@example.com"),
 *     @OA\Property(property="phone", type="string", example="+33123456789"),
 *     @OA\Property(property="job_title", type="string", example="Sales"),
 *     @OA\Property(property="locale", type="string", example="fr"),
 *     @OA\Property(property="timezone", type="string", example="Europe/Paris"),
 *     @OA\Property(property="team_id", type="string", example="01JABCDEFG12345HJK"),
 *     @OA\Property(property="owner_id", type="integer", example=12),
 *     @OA\Property(property="custom_fields", type="object")
 *     ,
 *     @OA\Property(property="it_tax_code", type="string", description="Codice Fiscale (16)"),
 *     @OA\Property(property="it_pec_email", type="string", description="Email PEC"),
 *     @OA\Property(property="it_sdi_code", type="string", description="Codice destinatario SDI (7)")
 * )
 */
class StoreContactRequest extends FormRequest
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
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            // Uniqueness is handled at the service layer to return 409 instead of 422
            'email' => ['nullable', 'email', 'max:255'],
            // E.164 format: leading + and up to 15 digits
            'phone' => ['nullable', 'string', 'max:50', 'regex:/^\+[1-9]\d{1,14}$/'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'locale' => ['nullable', 'string', 'max:8'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'team_id' => ['nullable', 'ulid', 'exists:teams,id'],
            'owner_id' => ['nullable', 'exists:users,id'],
            'company_id' => ['nullable', 'ulid'],
            'notes' => ['nullable', 'string'],
            'custom_fields' => ['nullable', 'array'],
            // Italy: legal entities may have an 11-digit codice fiscale (often same as P.IVA),
            // while individuals typically have a 16-char alphanumeric codice fiscale.
            'it_tax_code' => ['nullable', 'string', 'regex:/^(?:\d{11}|[A-Z0-9]{16})$/i'],
            'it_pec_email' => ['nullable', 'email', 'max:255'],
            'it_sdi_code' => ['nullable', 'string', 'size:7', 'regex:/^[A-Z0-9]{7}$/i'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $hasEmail = filled($this->input('email'));
            $hasPhone = filled($this->input('phone'));

            if (! $hasEmail && ! $hasPhone) {
                $validator->errors()->add('email', __('messages.validation.at_least_email_or_phone'));
            }

            $accountId = $this->user()?->account_id;

            if ($this->filled('team_id')) {
                $team = Team::query()->whereKey($this->input('team_id'))->first();

                if (! $team || $team->account_id !== $accountId) {
                    $validator->errors()->add('team_id', __('messages.validation.invalid_team'));
                }
            }

            if ($this->filled('owner_id')) {
                $owner = ContactOwner::query()->whereKey($this->input('owner_id'))->first();

                if (! $owner || $owner->account_id !== $accountId) {
                    $validator->errors()->add('owner_id', __('messages.validation.invalid_owner'));
                }
            }
        });
    }
}
