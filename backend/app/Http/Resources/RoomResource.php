<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'type' => $this->type,
            'monthly_price' => $this->monthly_price,
            'facilities' => $this->facilities,
            'status' => $this->status,
            'image_path' => $this->image_path,
            'active_occupancy' => $this->whenLoaded('activeOccupancy', fn () => new OccupancyResource($this->activeOccupancy)),
        ];
    }
}
