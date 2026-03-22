<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    /**
     * @return array<string,mixed>
     */
    public function rules(): array
    {
        return [
            // account_id, team_id, owner_id inferred from authenticated user
            'quote_id' => ['nullable', 'ulid', 'exists:quotes,id'],
            'company_id' => ['nullable', 'ulid', 'exists:companies,id'],
            'contact_id' => ['nullable', 'ulid', 'exists:contacts,id'],
            'status' => ['nullable', 'in:draft,sent,paid,overdue'],
            'issue_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'currency' => ['required', 'string', 'size:3'],
            'notes' => ['nullable', 'string'],
            'billing_json' => ['nullable', 'array'],
            'billing_json.address_line1' => ['nullable', 'string', 'max:160'],
            'billing_json.address_line2' => ['nullable', 'string', 'max:160'],
            'billing_json.city' => ['nullable', 'string', 'max:80'],
            'billing_json.postal_code' => ['nullable', 'string', 'max:30'],
            'billing_json.region' => ['nullable', 'string', 'max:80'],
            'billing_json.country' => ['nullable', 'string', 'max:2'],

            'lines' => ['nullable', 'array'],
            'lines.*.product_id' => ['nullable', 'ulid', 'exists:products,id'],
            'lines.*.description' => ['required', 'string'],
            'lines.*.qty' => ['required', 'numeric', 'min:0'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
            'lines.*.tax_rate' => ['nullable', 'numeric', 'min:0'],
            'lines.*.position' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
