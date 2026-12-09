<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTenantRequest;
use App\Http\Requests\UpdateTenantRequest;
use App\Http\Resources\TenantResource;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\UserResource;

class TenantController extends Controller
{
    public function index(\Illuminate\Http\Request $request): AnonymousResourceCollection
    {
        $limit = $request->integer('per_page', 50);
        return TenantResource::collection(Tenant::query()->with(['user', 'activeOccupancy.room'])->latest()->paginate($limit));
    }

    public function store(StoreTenantRequest $request): TenantResource
    {
        $tenant = DB::transaction(function () use ($request): Tenant {
            $data = $request->validated();
            $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password'], 'role' => 'tenant']);

            return Tenant::create([
                'user_id' => $user->id,
                'identity_number' => $data['identity_number'],
                'phone' => $data['phone'],
                'address' => $data['address'] ?? null,
            ]);
        });

        return new TenantResource($tenant->load('user'));
    }

    public function show(Tenant $tenant): TenantResource
    {
        return new TenantResource($tenant->load(['user', 'activeOccupancy.room']));
    }

    public function update(UpdateTenantRequest $request, Tenant $tenant): TenantResource
    {
        DB::transaction(function () use ($request, $tenant): void {
            $data = $request->validated();
            $tenant->user->update(array_filter(['name' => $data['name'] ?? null, 'email' => $data['email'] ?? null, 'password' => $data['password'] ?? null]));
            $tenant->update(array_filter(['identity_number' => $data['identity_number'] ?? null, 'phone' => $data['phone'] ?? null, 'address' => $data['address'] ?? null], fn ($value) => $value !== null));
        });

        return new TenantResource($tenant->fresh(['user', 'activeOccupancy.room']));
    }

    public function destroy(Tenant $tenant): JsonResponse
    {
        if ($tenant->activeOccupancy()->exists()) {
            return response()->json(['message' => 'Penghuni dengan kamar aktif tidak dapat dihapus.'], 422);
        }

        DB::transaction(function () use ($tenant): void {
            $tenant->user->delete();
        });

        return response()->json(['message' => 'Penghuni berhasil dihapus.']);
    }

    public function updateMyProfile(\Illuminate\Http\Request $request): JsonResponse
    {
        $tenant = $request->user()->tenant;
        abort_unless($tenant, 404, 'Data penghuni tidak ditemukan.');

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'string', 'max:30'],
            'address' => ['sometimes', 'nullable', 'string'],
        ]);

        if (isset($data['name'])) {
            $request->user()->update(['name' => $data['name']]);
        }
        $tenant->update(array_filter(['phone' => $data['phone'] ?? null, 'address' => $data['address'] ?? null], fn ($value) => $value !== null));

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'user' => new UserResource($request->user()->fresh(['tenant.activeOccupancy.room'])),
        ]);
    }
}
