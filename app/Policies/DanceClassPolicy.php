<?php

namespace App\Policies;

use App\Models\DanceClass;
use App\Models\User;

class DanceClassPolicy
{
    public function viewAsTeacher(User $user, DanceClass $danceClass): bool
    {
        return $user->isTeacher() && (int) $danceClass->teacher_id === (int) $user->id;
    }
}
