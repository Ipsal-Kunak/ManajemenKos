<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    protected $fillable = ['room_id', 'applicant_name', 'applicant_email', 'applicant_phone', 'planned_check_in', 'notes', 'status'];

    protected function casts(): array
    {
        return ['planned_check_in' => 'date'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
