<?php

namespace Database\Factories;

use App\Enums\DayOfWeek;
use App\Models\DanceClass;
use App\Models\Schedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $hour = fake()->numberBetween(8, 18);

        return [
            'dance_class_id' => DanceClass::factory(),
            'day_of_week' => fake()->randomElement(DayOfWeek::cases()),
            'start_time' => sprintf('%02d:00:00', $hour),
            'end_time' => sprintf('%02d:30:00', $hour + 1),
            'period' => 'Semester Ganjil 2026/2027',
            'room' => fake()->randomElement(['Studio A', 'Studio B', 'Hall Utama']),
        ];
    }
}
