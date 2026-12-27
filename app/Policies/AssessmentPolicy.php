<?php

namespace App\Policies;

use App\Enums\EnrollmentStatus;
use App\Models\Assessment;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\SettingService;

class AssessmentPolicy
{
    public function canTeacherGrade(User $user): bool
    {
        if (! $user->isTeacher()) {
            return false;
        }

        if (! app(SettingService::class)->bool('allow_teacher_grading', true)) {
            return false;
        }

        return (bool) ($user->teacherProfile?->can_input_grades ?? false);
    }

    public function createForEnrollment(User $user, Enrollment $enrollment): bool
    {
        if ($enrollment->status !== EnrollmentStatus::Approved) {
            return false;
        }

        if ($user->isSuperadmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            $enrollment->loadMissing('danceClass');

            return (int) $enrollment->danceClass?->teacher_id === (int) $user->id;
        }

        return false;
    }

    public function update(User $user, Assessment $assessment): bool
    {
        if ($user->isSuperadmin()) {
            return true;
        }

        if ($user->isTeacher()) {
            $assessment->loadMissing('enrollment.danceClass');

            return $assessment->enrollment?->status === EnrollmentStatus::Approved
                && (int) $assessment->enrollment?->danceClass?->teacher_id === (int) $user->id;
        }

        return false;
    }

    public function delete(User $user, Assessment $assessment): bool
    {
        return $user->isSuperadmin();
    }
}
