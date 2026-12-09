<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_and_receive_token(): void
    {
        $user = User::factory()->create(['email' => 'login@example.test', 'password' => 'password', 'role' => 'tenant']);

        $response = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password']);

        $response->assertOk()->assertJsonPath('user.email', $user->email)->assertJsonStructure(['token', 'user' => ['id', 'role']]);
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        User::factory()->create(['email' => 'login@example.test', 'password' => 'password']);

        $this->postJson('/api/login', ['email' => 'login@example.test', 'password' => 'wrong'])
            ->assertStatus(422)
            ->assertJson(['message' => 'Email atau kata sandi tidak sesuai.']);
    }

    public function test_admin_role_is_required_for_admin_routes(): void
    {
        Route::middleware(['auth:sanctum', 'role:admin'])->get('/api/admin-only', fn () => ['ok' => true]);
        $tenant = User::factory()->create(['role' => 'tenant']);
        Sanctum::actingAs($tenant);

        $this->getJson('/api/admin-only')
            ->assertForbidden()
            ->assertJson(['message' => 'Anda tidak memiliki akses ke resource ini.']);
    }
}
