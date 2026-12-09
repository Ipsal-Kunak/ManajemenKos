<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OccupancyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'room' => new RoomResource($this->whenLoaded('room')), 'tenant' => new TenantResource($this->whenLoaded('tenant')), 'check_in_date' => $this->check_in_date?->toDateString(), 'check_out_date' => $this->check_out_date?->toDateString(), 'status' => $this->status];
    }
}
