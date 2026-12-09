<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Room> */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    public function definition(): array
    {
        return ['number' => fake()->unique()->bothify('A-##'), 'type' => 'Standard', 'monthly_price' => 1200000, 'facilities' => 'Kasur, lemari, Wi-Fi', 'status' => 'available'];
    }
}
