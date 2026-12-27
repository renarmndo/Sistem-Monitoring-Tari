<?php

namespace App\Services;

use App\Enums\ClassStatus;
use App\Enums\EnrollmentStatus;
use App\Models\DanceClass;
use App\Models\Enrollment;
use App\Models\User;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class EnrollmentService
{
    /**
     * @throws DomainException
     */
    public function submit(User $student, DanceClass $class, ?string $note = null): Enrollment
    {
        if ($class->status !== ClassStatus::Open) {
            throw new DomainException('Pendaftaran untuk kelas ini sedang ditutup.');
        }

        $approvedCount = $class->approvedEnrollments()->count();
        if ($approvedCount >= $class->capacity) {
            throw new DomainException('Kuota kelas sudah penuh.');
        }

        $lockKey = Enrollment::lockKeyFor($student->id, $class->id);

        $hasActive = Enrollment::query()
            ->where('student_id', $student->id)
            ->where('dance_class_id', $class->id)
            ->whereIn('status', [EnrollmentStatus::Pending->value, EnrollmentStatus::Approved->value])
            ->exists();

        if ($hasActive) {
            throw new DomainException('Anda sudah memiliki pendaftaran aktif di kelas ini.');
        }

        try {
            return DB::transaction(function () use ($student, $class, $lockKey, $note): Enrollment {
                return Enrollment::query()->create([
                    'student_id' => $student->id,
                    'dance_class_id' => $class->id,
                    'status' => EnrollmentStatus::Pending,
                    'active_lock_key' => $lockKey,
                    'student_note' => filled($note) ? trim((string) $note) : null,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw new DomainException('Anda sudah memiliki pendaftaran aktif di kelas ini.');
        } catch (QueryException $e) {
            if (str_contains(strtolower($e->getMessage()), 'unique') || str_contains(strtolower($e->getMessage()), 'duplicate')) {
                throw new DomainException('Anda sudah memiliki pendaftaran aktif di kelas ini.');
            }

            throw $e;
        }
    }

    /**
     * @throws DomainException
     */
    public function approve(Enrollment $enrollment, User $admin): Enrollment
    {
        return DB::transaction(function () use ($enrollment, $admin): Enrollment {
            /** @var Enrollment $lockedEnrollment */
            $lockedEnrollment = Enrollment::query()
                ->lockForUpdate()
                ->findOrFail($enrollment->id);

            if ($lockedEnrollment->status !== EnrollmentStatus::Pending) {
                throw new DomainException('Hanya pendaftaran berstatus menunggu yang dapat disetujui.');
            }

            /** @var DanceClass $danceClass */
            $danceClass = DanceClass::query()
                ->lockForUpdate()
                ->findOrFail($lockedEnrollment->dance_class_id);

            $approvedCount = Enrollment::query()
                ->where('dance_class_id', $danceClass->id)
                ->where('status', EnrollmentStatus::Approved->value)
                ->count();

            if ($approvedCount >= $danceClass->capacity) {
                throw new DomainException('Kapasitas kelas sudah penuh, tidak dapat menyetujui pendaftaran ini.');
            }

            $lockedEnrollment->update([
                'status' => EnrollmentStatus::Approved,
                'rejection_reason' => null,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);

            return $lockedEnrollment->fresh(['student', 'danceClass', 'verifier']);
        });
    }

    /**
     * @throws DomainException
     */
    public function reject(Enrollment $enrollment, User $admin, string $reason): Enrollment
    {
        return DB::transaction(function () use ($enrollment, $admin, $reason): Enrollment {
            /** @var Enrollment $lockedEnrollment */
            $lockedEnrollment = Enrollment::query()
                ->lockForUpdate()
                ->findOrFail($enrollment->id);

            if ($lockedEnrollment->status !== EnrollmentStatus::Pending) {
                throw new DomainException('Hanya pendaftaran berstatus menunggu yang dapat ditolak.');
            }

            $lockedEnrollment->update([
                'status' => EnrollmentStatus::Rejected,
                'active_lock_key' => null,
                'rejection_reason' => trim($reason),
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);

            return $lockedEnrollment->fresh(['student', 'danceClass', 'verifier']);
        });
    }
}
