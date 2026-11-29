<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isStaff = $this->user()?->isStaff() ?? false;

        return [
            'tenancy_id' => ['required', 'exists:tenancies,id'],
            'invoice_id' => ['nullable', 'exists:invoices,id'],
            'amount' => ['required', 'integer', 'min:1000'],
            'paid_at' => ['required', 'date'],
            'method' => $isStaff
                ? ['required', 'in:cash']
                : ['required', 'in:transfer,cash'],
            'reference_note' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:confirmed,pending'],
            'confirm_duplicate' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tenancy_id' => 'Data hunian',
            'amount' => 'Nominal pembayaran',
            'paid_at' => 'Tanggal pembayaran',
            'method' => 'Metode pembayaran',
            'status' => 'Status konfirmasi',
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => ':attribute wajib diisi.',
            'amount.min' => ':attribute minimal Rp:min.',
            'paid_at.required' => ':attribute wajib diisi.',
            'method.required' => ':attribute wajib dipilih.',
            'method.in' => ':attribute harus berupa Transfer atau Tunai.',
        ];
    }
}
