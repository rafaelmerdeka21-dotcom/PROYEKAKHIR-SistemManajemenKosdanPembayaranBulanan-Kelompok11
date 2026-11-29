<?php

namespace App\Http\Requests;

use App\Models\Room;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        $room = $this->route('room');

        return $room instanceof Room && $this->user()->can('update', $room);
    }

    public function rules(): array
    {
        return [
            'number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('rooms', 'number')
                    ->where(fn (QueryBuilder $query) => $query
                        ->where('property_id', $this->route('room')->property_id)
                        ->whereNull('deleted_at'))
                    ->ignore($this->route('room')->id),
            ],
            'room_type' => ['required', Rule::in(array_keys(Room::TYPE_OPTIONS))],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'number' => 'Nomor kamar',
            'room_type' => 'Tipe kamar',
            'photo' => 'Foto kamar',
        ];
    }

    public function messages(): array
    {
        return [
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
