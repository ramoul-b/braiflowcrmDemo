<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // account_id, team_id, owner_id inferred from authenticated user
            'sku' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'unit_price' => ['required', 'numeric', 'min:0'],
            // Currency is inferred from the account if omitted
            'currency' => ['sometimes', 'string', 'size:3'],
            'tax_id' => ['nullable', 'ulid', 'exists:taxes,id'],
            'active' => ['boolean'],
            'custom_json' => ['nullable', 'array'],
        ];
    }
}
