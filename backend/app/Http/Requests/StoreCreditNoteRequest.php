<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCreditNoteRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    /**
     * @return array<string,mixed>
     */
    public function rules(): array
    {
        return [
            'invoice_id' => ['required', 'ulid', 'exists:invoices,id'],
            'reason' => ['nullable', 'string', 'max:255'],
            'total' => ['nullable', 'numeric', 'min:0.01'],
            'lines' => ['nullable', 'array'],
            'lines.*.description' => ['required_with:lines', 'string'],
            'lines.*.qty' => ['required_with:lines', 'numeric', 'min:0'],
            'lines.*.unit_price' => ['required_with:lines', 'numeric', 'min:0'],
            'lines.*.tax_rate' => ['nullable', 'numeric', 'min:0'],
            'lines.*.position' => ['nullable', 'integer', 'min:0'],
        ];
    }
}

