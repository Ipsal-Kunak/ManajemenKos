<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'applicant_name' => $this->applicant_name, 'applicant_email' => $this->applicant_email, 'applicant_phone' => $this->applicant_phone, 'planned_check_in' => $this->planned_check_in?->toDateString(), 'status' => $this->status, 'room' => new RoomResource($this->whenLoaded('room'))];
    }
}
