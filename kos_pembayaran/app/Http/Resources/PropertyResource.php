<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PropertyResource extends JsonResource
{
    /**
     * Modul 4: Transformasi data API Property
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'timezone' => $this->timezone,
            'bank_info' => [
                'bank_name' => $this->bank_name,
                'bank_account_no' => $this->bank_account_no,
                'bank_account_name' => $this->bank_account_name,
            ],
            'utilities_mode' => $this->utilities_mode,
            'bill_creation_days' => $this->bill_creation_days,
            'is_active' => $this->is_active,
            'rooms' => RoomResource::collection($this->whenLoaded('rooms')),
            'rooms_count' => $this->whenCounted('rooms'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
