<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules;

/**
 * @OA\Schema(
 *     schema="RegisterRequest",
 *     required={"company_name","name","email","password","password_confirmation"},
 *     @OA\Property(property="company_name", type="string", maxLength=255, example="Acme"),
 *     @OA\Property(property="locale", type="string", maxLength=8, example="fr"),
 *     @OA\Property(property="currency", type="string", maxLength=3, example="EUR"),
 *     @OA\Property(property="timezone", type="string", maxLength=64, example="Europe/Paris"),
 *     @OA\Property(property="country_code", type="string", maxLength=2, example="FR"),
 *     @OA\Property(property="team_name", type="string", maxLength=120, example="Sales"),
 *     @OA\Property(property="name", type="string", maxLength=255, example="Jane Doe"),
 *     @OA\Property(property="email", type="string", format="email", maxLength=255, example="jane@example.com"),
 *     @OA\Property(property="password", type="string", format="password", example="Password123!"),
 *     @OA\Property(property="password_confirmation", type="string", format="password", example="Password123!")
 * )
 */
class RegisterRequest extends FormRequest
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
            'company_name' => ['required', 'string', 'max:255'],
            'locale' => ['nullable', 'string', 'max:8'],
            'currency' => ['nullable', 'string', 'size:3'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'team_name' => ['nullable', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ];
    }
}
