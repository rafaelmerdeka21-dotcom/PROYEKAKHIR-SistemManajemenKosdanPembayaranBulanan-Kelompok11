<?php

namespace App\Http\Requests;

use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreCheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('resident_email');

        if (is_string($email)) {
            $this->merge(['resident_email' => Str::lower(trim($email))]);
        }
    }

    public function rules(): array
    {
        return [
            'resident_email' => [
                'required',
                'email',
                'max:255',
                Rule::exists('users', 'email')->where(
                    fn (QueryBuilder $query) => $query
                        ->where('role', 'resident')
                        ->where('status', 'active'),
                ),
            ],
            'whatsapp_number' => ['required', 'string', 'max:20'],
            'start_date' => ['required', 'date'],
            'deposit_amount' => ['required', 'integer', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        return [
            'resident_email' => 'Email akun penghuni',
            'whatsapp_number' => 'Nomor WhatsApp',
            'start_date' => 'Tanggal masuk',
            'deposit_amount' => 'Nominal deposit',
        ];
    }

    public function messages(): array
    {
        return [
            'resident_email.required' => ':attribute wajib diisi.',
            'resident_email.exists' => 'Email harus milik akun Penghuni yang aktif dan sudah terdaftar.',
            'whatsapp_number.required' => ':attribute wajib diisi.',
            'start_date.required' => ':attribute wajib diisi.',
            'deposit_amount.required' => ':attribute wajib diisi.',
        ];
    }
}
