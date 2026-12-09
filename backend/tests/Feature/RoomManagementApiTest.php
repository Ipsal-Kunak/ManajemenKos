<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoomManagementApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_list_rooms(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $data = ['number' => 'B-01', 'type' => 'Standard', 'monthly_price' => 1500000, 'facilities' => 'Wi-Fi', 'status' => 'available'];

        $this->postJson('/api/rooms', $data)->assertCreated()->assertJsonPath('data.number', 'B-01');
        $this->getJson('/api/rooms')->assertOk()->assertJsonPath('data.0.number', 'B-01');
    }

    public function test_admin_can_check_in_and_check_out_tenant(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $room = Room::factory()->create(['status' => 'available']);
        $tenant = Tenant::factory()->create();

        $checkIn = $this->postJson('/api/occupancies/check-in', ['room_id' => $room->id, 'tenant_id' => $tenant->id, 'check_in_date' => '2026-10-22']);
        $checkIn->assertCreated()->assertJsonPath('data.status', 'active');
        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'status' => 'occupied']);

        $occupancyId = $checkIn->json('data.id');
        $this->patchJson('/api/occupancies/'.$occupancyId.'/check-out', ['check_out_date' => '2026-10-30'])->assertOk()->assertJsonPath('data.status', 'checked_out');
        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'status' => 'available']);
    }

    public function test_check_in_rejects_already_occupied_room(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $room = Room::factory()->create(['status' => 'occupied']);
        $tenant = Tenant::factory()->create();

        $this->postJson('/api/occupancies/check-in', ['room_id' => $room->id, 'tenant_id' => $tenant->id, 'check_in_date' => '2026-10-22'])->assertStatus(422)->assertJsonValidationErrors('room_id');
    }
}
