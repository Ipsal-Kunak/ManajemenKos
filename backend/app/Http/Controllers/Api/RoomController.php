<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRoomRequest;
use App\Http\Requests\UpdateRoomRequest;
use App\Http\Resources\RoomResource;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

use Illuminate\Support\Facades\Storage;

class RoomController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return RoomResource::collection(Room::query()->with('activeOccupancy.tenant.user')->latest()->paginate(50));
    }

    public function store(StoreRoomRequest $request): RoomResource
    {
        $data = $request->validated();
        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('rooms', 'public');
        }

        return new RoomResource(Room::create($data));
    }

    public function show(Room $room): RoomResource
    {
        return new RoomResource($room->load('activeOccupancy.tenant.user'));
    }

    public function update(UpdateRoomRequest $request, Room $room): RoomResource
    {
        $data = $request->validated();
        if ($request->hasFile('image')) {
            if ($room->image_path) {
                Storage::disk('public')->delete($room->image_path);
            }
            $data['image_path'] = $request->file('image')->store('rooms', 'public');
        }

        $room->update($data);

        return new RoomResource($room->fresh('activeOccupancy.tenant.user'));
    }

    public function destroy(Room $room): JsonResponse
    {
        if ($room->activeOccupancy()->exists()) {
            return response()->json(['message' => 'Kamar yang sedang dihuni tidak dapat dihapus.'], 422);
        }

        if ($room->image_path) {
            Storage::disk('public')->delete($room->image_path);
        }

        $room->delete();

        return response()->json(['message' => 'Kamar berhasil dihapus.']);
    }
}
