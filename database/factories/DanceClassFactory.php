<?php

namespace Database\Factories;

use App\Enums\ClassStatus;
use App\Models\Category;
use App\Models\DanceClass;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DanceClass>
 */
class DanceClassFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Kelas '.Str::title(fake()->unique()->words(2, true));

        return [
            'category_id' => Category::factory(),
            'teacher_id' => User::factory()->teacher(),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->paragraph(2),
            'capacity' => 15,
            'status' => ClassStatus::Open,
        ];
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ClassStatus::Open,
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ClassStatus::Closed,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ClassStatus::Archived,
        ]);
    }

    public function capacity(int $capacity): static
    {
        return $this->state(fn (array $attributes) => [
            'capacity' => $capacity,
        ]);
    }
}
