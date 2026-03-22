<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreQuoteRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    /**
     * @return array<string,mixed>
     */
    public function rules(): array
    {
        return [
            // account_id, team_id, owner_id inferred from authenticated user
            'number' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:draft,sent,accepted,declined,cancelled,awaiting_approval'],
            'issue_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'currency' => ['required', 'string', 'size:3'],
            'company_id' => ['nullable', 'ulid', 'exists:companies,id'],
            'contact_id' => ['nullable', 'ulid', 'exists:contacts,id'],
            'deal_id' => ['nullable', 'ulid', 'exists:deals,id'],
            'billing_json' => ['nullable', 'array'],
            'shipping_json' => ['nullable', 'array'],
            'notes' => ['nullable', 'string'],
            'terms' => ['nullable', 'string'],
            'custom_json' => ['nullable', 'array'],
            'lines' => ['nullable', 'array'],
            'lines.*.product_id' => ['nullable', 'ulid', 'exists:products,id'],
            'lines.*.description' => ['required', 'string'],
            'lines.*.quantity' => ['required', 'numeric', 'min:0'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
            'lines.*.discount_type' => ['nullable', 'in:none,amount,percent'],
            'lines.*.discount_value' => ['nullable', 'numeric', 'min:0'],
            'lines.*.tax_id' => ['nullable', 'ulid', 'exists:taxes,id'],
            'lines.*.position' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
