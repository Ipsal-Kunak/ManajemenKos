<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookingResource;
use App\Http\Resources\RoomResource;
use App\Models\Booking;
use App\Models\Room;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function publicRooms(Request $r)
    {
        $q = Room::query()->where('status', 'available');
        if ($r->type) {
            $q->where('type', $r->type);
        } if ($r->max_price) {
            $q->where('monthly_price', '<=', $r->max_price);
        }

return RoomResource::collection($q->paginate(12));
    }

    public function store(Request $r, Room $room)
    {
        abort_if($room->status !== 'available', 422, 'Kamar tidak tersedia.');
        $d = $r->validate(['applicant_name' => ['required', 'string'], 'applicant_email' => ['required', 'email'], 'applicant_phone' => ['required', 'string'], 'planned_check_in' => ['required', 'date'], 'notes' => ['nullable', 'string']]);

        return new BookingResource($room->bookings()->create($d));
    }

    public function index()
    {
        return BookingResource::collection(Booking::with('room')->latest()->paginate(15));
    }

    public function review(Request $r, Booking $booking)
    {
        $d = $r->validate(['status' => ['required', 'in:approved,rejected']]);
        $booking->update($d);

        return new BookingResource($booking->load('room'));
    }
}
