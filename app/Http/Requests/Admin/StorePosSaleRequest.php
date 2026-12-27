<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StorePosSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'pos_outlet_id' => ['required', 'exists:pos_outlets,id'],
            'sale_date' => ['required', 'date'],
            'net_revenue' => ['required', 'numeric', 'min:0'],
            'gross_revenue' => ['nullable', 'numeric', 'min:0'],
            'transaction_count' => ['required', 'integer', 'min:0'],
            'cash_total' => ['nullable', 'numeric', 'min:0'],
            'non_cash_total' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
