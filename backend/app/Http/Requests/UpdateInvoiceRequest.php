<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInvoiceRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    /**
     * @return array<string,mixed>
     */
    public function rules(): array
    {
        return [
            'quote_id' => ['sometimes', 'nullable', 'ulid', 'exists:quotes,id'],
            'company_id' => ['sometimes', 'nullable', 'ulid', 'exists:companies,id'],
            'contact_id' => ['sometimes', 'nullable', 'ulid', 'exists:contacts,id'],
            'status' => ['sometimes', 'in:draft,sent,paid,overdue'],
            'issue_date' => ['sometimes', 'date'],
            'due_date' => ['sometimes', 'date'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'notes' => ['sometimes', 'nullable', 'string'],
            'billing_json' => ['sometimes', 'nullable', 'array'],
            'billing_json.address_line1' => ['nullable', 'string', 'max:160'],
            'billing_json.address_line2' => ['nullable', 'string', 'max:160'],
            'billing_json.city' => ['nullable', 'string', 'max:80'],
            'billing_json.postal_code' => ['nullable', 'string', 'max:30'],
            'billing_json.region' => ['nullable', 'string', 'max:80'],
            'billing_json.country' => ['nullable', 'string', 'max:2'],

            'lines' => ['nullable', 'array'],
            'lines.*.id' => ['nullable', 'ulid'],
            'lines.*.product_id' => ['nullable', 'ulid', 'exists:products,id'],
            'lines.*.description' => ['required', 'string'],
            'lines.*.qty' => ['required', 'numeric', 'min:0'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
            'lines.*.tax_rate' => ['nullable', 'numeric', 'min:0'],
            'lines.*.position' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
