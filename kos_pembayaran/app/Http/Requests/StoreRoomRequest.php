<?php

namespace App\Http\Requests;

use App\Models\Room;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'property_id' => [
                'required',
                Rule::exists('properties', 'id')->where(
                    fn (QueryBuilder $query) => $query
                        ->where('user_id', $this->user()->id)
                        ->where('is_active', true)
                ),
            ],
            'number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('rooms', 'number')->where(
                    fn (QueryBuilder $query) => $query
                        ->where('property_id', $this->input('property_id'))
                        ->whereNull('deleted_at')
                ),
            ],
            'room_type' => ['required', Rule::in(array_keys(Room::TYPE_OPTIONS))],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function attributes(): array
    {
        return [
            'property_id' => 'Properti kos',
            'number' => 'Nomor kamar',
            'room_type' => 'Tipe kamar',
            'photo' => 'Foto kamar',
        ];
    }

    public function messages(): array
    {
        return [
            'property_id.required' => ':attribute wajib dipilih.',
            'property_id.exists' => ':attribute yang dipilih tidak valid.',
            'number.required' => ':attribute wajib diisi.',
            'number.unique' => ':attribute sudah terdaftar pada kos ini.',
            'room_type.required' => ':attribute wajib dipilih.',
            'room_type.in' => ':attribute yang dipilih tidak valid.',
            'photo.image' => ':attribute harus berupa file gambar.',
            'photo.mimes' => ':attribute harus berformat JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran :attribute maksimal 2 MB.',
        ];
    }
}
