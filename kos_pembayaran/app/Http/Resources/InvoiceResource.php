<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    /**
     * Modul 4: Transformasi data API Invoice
     */
    public function toArray(Request $request): array
    {
        $paid = $this->paidAmount();
        $remaining = max(0, $this->total - $paid);

        return [
            'id' => $this->id,
            'period' => $this->period,
            'issue_date' => $this->issue_date?->format('Y-m-d'),
            'due_date' => $this->due_date?->format('Y-m-d'),
            'status' => $this->status,
            'status_label' => $this->status_label,
            'total' => $this->total,
            'paid_amount' => $paid,
            'remaining_amount' => $remaining,
            'is_handled' => $this->is_handled,
            'room' => $this->whenLoaded('tenancy', function () {
                return [
                    'room_number' => $this->tenancy?->room?->number,
                    'tenant_name' => $this->tenancy?->tenant?->name,
                    'tenant_phone' => $this->tenancy?->tenant?->whatsapp_number,
                ];
            }),
            'items' => $this->whenLoaded('items', function () {
                return $this->items->map(fn ($item) => [
                    'id' => $item->id,
                    'type' => $item->type,
                    'description' => $item->description,
                    'amount' => $item->amount,
                    'waived_amount' => $item->waived_amount,
                    'effective_amount' => $item->effectiveAmount(),
                ]);
            }),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
