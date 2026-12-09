<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckInRequest;
use App\Http\Requests\CheckOutRequest;
use App\Http\Resources\OccupancyResource;
use App\Models\Occupancy;
use App\Services\OccupancyService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OccupancyController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return OccupancyResource::collection(Occupancy::query()->with(['room', 'tenant.user'])->latest()->paginate(15));
    }

    public function checkIn(CheckInRequest $request, OccupancyService $occupancyService): OccupancyResource
    {
        $occupancy = $occupancyService->checkIn(
            $request->integer('room_id'),
            $request->integer('tenant_id'),
            $request->string('check_in_date')->toString(),
        );

        return new OccupancyResource($occupancy);
    }

    public function checkOut(CheckOutRequest $request, Occupancy $occupancy, OccupancyService $occupancyService): OccupancyResource
    {
        return new OccupancyResource($occupancyService->checkOut($occupancy, $request->validated('check_out_date')));
    }
}
