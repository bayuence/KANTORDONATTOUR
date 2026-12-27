<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class AdminLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (!$this->filled('dob') && $this->filled(['dob_day', 'dob_month', 'dob_year'])) {
            $day = str_pad((string) $this->input('dob_day'), 2, '0', STR_PAD_LEFT);
            $month = str_pad((string) $this->input('dob_month'), 2, '0', STR_PAD_LEFT);
            $year = str_pad((string) $this->input('dob_year'), 4, '0', STR_PAD_LEFT);

            $this->merge([
                'dob' => "{$year}-{$month}-{$day}",
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'dob' => ['required', 'date_format:Y-m-d'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'dob.required' => 'Tanggal, bulan, dan tahun lahir wajib diisi.',
            'dob.date_format' => 'Tanggal lahir tidak valid.',
        ];
    }
}
