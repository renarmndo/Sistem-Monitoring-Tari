<?php

namespace Database\Factories;

use App\Enums\Grade;
use App\Models\Assessment;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assessment>
 */
class AssessmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $score = fake()->randomFloat(2, 65, 98);

        return [
            'enrollment_id' => Enrollment::factory()->approved(),
            'period' => 'Semester Ganjil 2026/2027',
            'assessment_date' => now()->toDateString(),
            'score' => $score,
            'grade' => Grade::fromScore($score),
            'evaluation_notes' => fake()->sentence(10),
            'progress_notes' => fake()->sentence(10),
            'created_by' => User::factory()->teacher(),
            'updated_by' => null,
        ];
    }

    public function withoutScore(): static
    {
        return $this->state(fn (array $attributes) => [
            'score' => null,
            'grade' => null,
        ]);
    }
}
