<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TenantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'identity_number' => $this->identity_number, 'phone' => $this->phone, 'address' => $this->address, 'user' => new UserResource($this->whenLoaded('user')), 'active_occupancy' => $this->whenLoaded('activeOccupancy', fn () => new OccupancyResource($this->activeOccupancy))];
    }
}
