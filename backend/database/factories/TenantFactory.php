<?php

namespace Database\Factories;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Tenant> */
class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    public function definition(): array
    {
        return ['user_id' => User::factory()->state(['role' => 'tenant']), 'identity_number' => fake()->unique()->numerify('################'), 'phone' => fake()->numerify('08##########'), 'address' => fake()->address()];
    }
}
