<?php

namespace App\Enums;

enum UserRole: string
{
    case Superadmin = 'superadmin';
    case Teacher = 'teacher';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin',
            self::Teacher => 'Guru',
            self::Student => 'Siswa',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Superadmin => 'admin.dashboard',
            self::Teacher => 'teacher.dashboard',
            self::Student => 'student.dashboard',
        };
    }
}
