<?php

namespace App\Support;

use App\Enums\EnrollmentStatus;
use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Facades\Route;

class Navigation
{
    /**
     * @return array<int, array{group: ?string, items: array<int, array{label: string, route: string, url: string, icon: string, active: bool, badge: ?int}>}>
     */
    public static function for(?User $user): array
    {
        if (! $user) {
            return [];
        }

        return match ($user->role) {
            UserRole::Superadmin => self::adminMenu(),
            UserRole::Teacher => self::teacherMenu(),
            UserRole::Student => self::studentMenu(),
        };
    }

    /**
     * @return array<int, array{group: ?string, items: array<int, array<string, mixed>>}>
     */
    private static function adminMenu(): array
    {
        $pendingCount = Enrollment::query()
            ->where('status', EnrollmentStatus::Pending->value)
            ->count();

        return [
            [
                'group' => 'Utama',
                'items' => [
                    self::item('Dashboard', 'admin.dashboard', 'layout-dashboard', ['admin.dashboard']),
                ],
            ],
            [
                'group' => 'Pengguna',
                'items' => [
                    self::item('Manajemen Siswa', 'admin.students.index', 'users', ['admin.students.*']),
                    self::item('Manajemen Guru', 'admin.teachers.index', 'graduation-cap', ['admin.teachers.*']),
                ],
            ],
            [
                'group' => 'Akademik',
                'items' => [
                    self::item('Manajemen Kategori', 'admin.categories.index', 'tags', ['admin.categories.*']),
                    self::item('Manajemen Kelas', 'admin.classes.index', 'book-open', ['admin.classes.*']),
                    self::item('Manajemen Jadwal', 'admin.schedules.index', 'calendar', ['admin.schedules.*']),
                ],
            ],
            [
                'group' => 'Operasional',
                'items' => [
                    self::item(
                        'Manajemen Pendaftaran',
                        'admin.enrollments.index',
                        'clipboard-check',
                        ['admin.enrollments.*'],
                        $pendingCount > 0 ? $pendingCount : null
                    ),
                    self::item('Manajemen Nilai', 'admin.assessments.index', 'star', ['admin.assessments.*']),
                    self::item('Laporan', 'admin.reports.index', 'file-text', ['admin.reports.*']),
                    self::item('Pengaturan Sistem', 'admin.settings.edit', 'settings', ['admin.settings.*']),
                ],
            ],
        ];
    }

    /**
     * @return array<int, array{group: ?string, items: array<int, array<string, mixed>>}>
     */
    private static function teacherMenu(): array
    {
        return [
            [
                'group' => null,
                'items' => [
                    self::item('Dashboard', 'teacher.dashboard', 'layout-dashboard', ['teacher.dashboard']),
                    self::item('Kelas Saya', 'teacher.classes.index', 'book-open', ['teacher.classes.*']),
                    self::item('Jadwal Mengajar', 'teacher.schedules.index', 'calendar', ['teacher.schedules.*']),
                    self::item('Daftar Siswa', 'teacher.students.index', 'users', ['teacher.students.*']),
                    self::item('Penilaian Siswa', 'teacher.assessments.index', 'star', ['teacher.assessments.*']),
                    self::item('Profil Saya', 'profile.edit', 'user', ['profile.*']),
                ],
            ],
        ];
    }

    /**
     * @return array<int, array{group: ?string, items: array<int, array<string, mixed>>}>
     */
    private static function studentMenu(): array
    {
        return [
            [
                'group' => null,
                'items' => [
                    self::item('Dashboard', 'student.dashboard', 'layout-dashboard', ['student.dashboard']),
                    self::item('Daftar Kelas', 'student.classes.index', 'book-open', ['student.classes.*', 'student.enrollments.*']),
                    self::item('Kelas Saya', 'student.my-classes.index', 'graduation-cap', ['student.my-classes.*']),
                    self::item('Jadwal Tari', 'student.schedules.index', 'calendar', ['student.schedules.*']),
                    self::item('Nilai dan Evaluasi', 'student.assessments.index', 'star', ['student.assessments.*']),
                    self::item('Profil Saya', 'profile.edit', 'user', ['profile.*']),
                ],
            ],
        ];
    }

    /**
     * @param  array<int, string>  $activePatterns
     * @return array{label: string, route: string, url: string, icon: string, active: bool, badge: ?int}
     */
    private static function item(
        string $label,
        string $route,
        string $icon,
        array $activePatterns,
        ?int $badge = null
    ): array {
        return [
            'label' => $label,
            'route' => $route,
            'url' => Route::has($route) ? route($route) : '#',
            'icon' => $icon,
            'active' => request()->routeIs($activePatterns),
            'badge' => $badge,
        ];
    }
}
