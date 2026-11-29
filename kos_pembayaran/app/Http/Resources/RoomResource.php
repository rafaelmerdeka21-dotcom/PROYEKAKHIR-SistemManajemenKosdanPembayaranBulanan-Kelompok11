<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomResource extends JsonResource
{
    /**
     * Modul 4: Transformasi data API Room dengan whenLoaded
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'property_id' => $this->property_id,
            'number' => $this->number,
            'room_type' => $this->room_type,
            'room_type_label' => $this->roomTypeLabel(),
            'room_type_description' => $this->roomTypeDetails()['description'] ?? null,
            'photo_url' => $this->photoUrl(),
            'default_rent' => $this->default_rent,
            'default_rent_formatted' => 'Rp'.number_format($this->default_rent, 0, ',', '.'),
            'status' => $this->status,
            'is_active' => $this->is_active,
            'property' => new PropertyResource($this->whenLoaded('property')),
            'tenant' => $this->whenLoaded('activeTenancy', function () {
                $tenant = $this->activeTenancy?->tenant;
                if (! $tenant) {
                    return null;
                }

                return [
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'phone' => $tenant->whatsapp_number,
                    'rent_amount' => $this->activeTenancy->rent_amount,
                    'due_day' => $this->activeTenancy->due_day,
                ];
            }),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
