<?php

namespace Database\Factories;

use App\Enums\EnrollmentStatus;
use App\Models\DanceClass;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => User::factory()->student(),
            'dance_class_id' => DanceClass::factory(),
            'status' => EnrollmentStatus::Pending,
            'active_lock_key' => null,
            'student_note' => null,
            'rejection_reason' => null,
            'verified_by' => null,
            'verified_at' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Enrollment $enrollment): void {
            if ($enrollment->status === EnrollmentStatus::Rejected) {
                $enrollment->active_lock_key = null;

                return;
            }

            if ($enrollment->active_lock_key === null && $enrollment->student_id && $enrollment->dance_class_id) {
                $enrollment->active_lock_key = Enrollment::lockKeyFor(
                    (int) $enrollment->student_id,
                    (int) $enrollment->dance_class_id
                );
            }
        });
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EnrollmentStatus::Pending,
            'verified_by' => null,
            'verified_at' => null,
            'rejection_reason' => null,
        ]);
    }

    public function approved(?User $verifier = null): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EnrollmentStatus::Approved,
            'verified_by' => $verifier?->id ?? User::factory()->superadmin(),
            'verified_at' => now(),
            'rejection_reason' => null,
        ]);
    }

    public function rejected(?User $verifier = null, string $reason = 'Belum memenuhi syarat kelas.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => EnrollmentStatus::Rejected,
            'active_lock_key' => null,
            'verified_by' => $verifier?->id ?? User::factory()->superadmin(),
            'verified_at' => now(),
            'rejection_reason' => $reason,
        ]);
    }
}
