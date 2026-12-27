<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\StudentProfile;
use App\Models\TeacherProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('08##########'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Student,
            'is_active' => true,
            'avatar_path' => null,
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function superadmin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Superadmin,
        ]);
    }

    public function teacher(bool $canInputGrades = true): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Teacher,
        ])->afterCreating(function (User $user) use ($canInputGrades): void {
            TeacherProfile::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'specialization' => fake()->randomElement(['Ballet Klasik', 'Hip-Hop', 'Tari Tradisional', 'Kontemporer']),
                    'bio' => fake()->sentence(12),
                    'can_input_grades' => $canInputGrades,
                ]
            );
        });
    }

    public function student(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => UserRole::Student,
        ])->afterCreating(function (User $user): void {
            StudentProfile::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'date_of_birth' => fake()->dateTimeBetween('-25 years', '-6 years')->format('Y-m-d'),
                    'address' => fake()->address(),
                ]
            );
        });
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
