<?php

namespace App\Services;

use App\Models\Occupancy;
use App\Models\Room;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OccupancyService
{
    public function checkIn(int $roomId, int $tenantId, string $checkInDate): Occupancy
    {
        return DB::transaction(function () use ($roomId, $tenantId, $checkInDate): Occupancy {
            $room = Room::query()->lockForUpdate()->findOrFail($roomId);
            $tenant = Tenant::query()->lockForUpdate()->findOrFail($tenantId);

            if ($room->status !== 'available' || $room->activeOccupancy()->exists()) {
                throw ValidationException::withMessages(['room_id' => 'Kamar tidak tersedia atau masih dihuni.']);
            }

            if ($tenant->activeOccupancy()->exists()) {
                throw ValidationException::withMessages(['tenant_id' => 'Penghuni masih memiliki kamar aktif.']);
            }

            $occupancy = $tenant->occupancies()->create([
                'room_id' => $room->id,
                'check_in_date' => $checkInDate,
                'status' => 'active',
            ]);
            $room->update(['status' => 'occupied']);

            return $occupancy->load(['room', 'tenant.user']);
        });
    }

    public function checkOut(Occupancy $occupancy, string $checkOutDate): Occupancy
    {
        return DB::transaction(function () use ($occupancy, $checkOutDate): Occupancy {
            $occupancy = Occupancy::query()->lockForUpdate()->with('room')->findOrFail($occupancy->id);

            if ($occupancy->status !== 'active') {
                throw ValidationException::withMessages(['occupancy' => 'Penghuni ini sudah check-out.']);
            }

            $occupancy->update(['status' => 'checked_out', 'check_out_date' => $checkOutDate]);
            $occupancy->room->update(['status' => 'available']);

            return $occupancy->fresh(['room', 'tenant.user']);
        });
    }
}
