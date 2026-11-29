<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'timezone' => ['required', 'string', 'in:Asia/Jakarta,Asia/Makassar,Asia/Jayapura'],
            'bank_name' => ['nullable', 'string', 'max:50'],
            'bank_account_no' => ['nullable', 'string', 'max:50'],
            'bank_account_name' => ['nullable', 'string', 'max:100'],
            'utilities_mode' => ['required', 'in:included,separated'],
            'bill_creation_days' => ['required', 'integer', 'min:1', 'max:30'],
            'is_penalty_active' => ['nullable', 'boolean'],
            'amount_per_day' => ['nullable', 'integer', 'min:0'],
            'grace_days' => ['nullable', 'integer', 'min:0', 'max:30'],
            'max_days' => ['nullable', 'integer', 'min:1', 'max:60'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'Nama properti kos',
            'timezone' => 'Zona waktu',
            'utilities_mode' => 'Pengaturan utilitas',
            'bill_creation_days' => 'Hari pembuatan tagihan',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => ':attribute wajib diisi.',
            'timezone.required' => ':attribute wajib dipilih.',
            'bill_creation_days.required' => ':attribute wajib diisi.',
            'bill_creation_days.min' => ':attribute minimal :min hari.',
        ];
    }
}
