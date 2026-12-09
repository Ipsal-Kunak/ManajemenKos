<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Room extends Model
{
    use HasFactory;

    protected $fillable = ['number', 'type', 'monthly_price', 'facilities', 'status', 'image_path'];

    protected function casts(): array
    {
        return ['monthly_price' => 'decimal:2'];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function occupancies(): HasMany
    {
        return $this->hasMany(Occupancy::class);
    }

    public function activeOccupancy(): HasOne
    {
        return $this->hasOne(Occupancy::class)->where('status', 'active');
    }
}
