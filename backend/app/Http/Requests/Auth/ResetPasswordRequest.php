<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules;

/**
 * @OA\Schema(
 *     schema="ResetPasswordRequest",
 *     required={"token","email","password","password_confirmation"},
 *     @OA\Property(property="token", type="string", example="abcdef"),
 *     @OA\Property(property="email", type="string", format="email", example="owner@example.com"),
 *     @OA\Property(property="password", type="string", format="password", example="Password123!"),
 *     @OA\Property(property="password_confirmation", type="string", format="password", example="Password123!")
 * )
 */
class ResetPasswordRequest extends FormRequest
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
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ];
    }
}
