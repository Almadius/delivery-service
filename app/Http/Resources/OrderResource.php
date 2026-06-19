<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Infrastructure\Persistence\Eloquent\Models\Order */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'external_id' => $this->external_id,
            'customer_name' => $this->customer_name,
            'phone' => $this->phone,
            'pickup_address' => $this->pickup_address,
            'delivery_address' => $this->delivery_address,
            'delivery_date' => $this->delivery_date?->toDateString(),
            'status' => $this->status?->value,
            'created_at' => $this->created_at?->toIso8601String(),
            'courier' => $this->when(
                $this->relationLoaded('latestAssignment') && $this->latestAssignment !== null,
                fn () => new CourierResource($this->latestAssignment->courier),
            ),
            'status_history' => $this->when(
                $this->relationLoaded('statusHistories'),
                fn () => OrderStatusHistoryResource::collection($this->statusHistories),
            ),
        ];
    }
}
