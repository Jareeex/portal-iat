<?php

namespace Database\Factories;

use App\Modules\Hr\Models\AttendanceWorkLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceWorkLocation>
 */
class AttendanceWorkLocationFactory extends Factory
{
    protected $model = AttendanceWorkLocation::class;

    /** @return array{name: string, latitude: float, longitude: float, radius_meters: int} */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'radius_meters' => fake()->numberBetween(50, 1000),
        ];
    }
}
