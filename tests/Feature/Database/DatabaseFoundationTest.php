<?php

use App\Enums\ClassStatus;
use App\Enums\DayOfWeek;
use App\Enums\EnrollmentStatus;
use App\Enums\Grade;
use App\Models\Assessment;
use App\Models\Category;
use App\Models\DanceClass;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\SuperadminSeeder;
use Database\Seeders\SystemSettingSeeder;
use Illuminate\Database\QueryException;

it('rejects duplicate active_lock_key on enrollments', function () {
    $student = User::factory()->student()->create();
    $class = DanceClass::factory()->create();

    Enrollment::factory()
        ->for($student, 'student')
        ->for($class)
        ->pending()
        ->create();

    expect(fn () => Enrollment::query()->create([
        'student_id' => $student->id,
        'dance_class_id' => $class->id,
        'status' => EnrollmentStatus::Pending,
        'active_lock_key' => Enrollment::lockKeyFor($student->id, $class->id),
    ]))->toThrow(QueryException::class);
});

it('allows multiple rejected enrollments with null active_lock_key and re-enrollment', function () {
    $student = User::factory()->student()->create();
    $class = DanceClass::factory()->create();
    $admin = User::factory()->superadmin()->create();

    $firstRejected = Enrollment::factory()
        ->for($student, 'student')
        ->for($class)
        ->rejected($admin, 'Alasan 1')
        ->create();

    $secondRejected = Enrollment::factory()
        ->for($student, 'student')
        ->for($class)
        ->rejected($admin, 'Alasan 2')
        ->create();

    $reEnrollment = Enrollment::factory()
        ->for($student, 'student')
        ->for($class)
        ->pending()
        ->create();

    expect($firstRejected->active_lock_key)->toBeNull()
        ->and($secondRejected->active_lock_key)->toBeNull()
        ->and($reEnrollment->active_lock_key)->toBe(Enrollment::lockKeyFor($student->id, $class->id))
        ->and(Enrollment::query()->count())->toBe(3);
});

it('maps numeric scores to grades accurately at boundaries', function () {
    expect(Grade::fromScore(100.00))->toBe(Grade::A)
        ->and(Grade::fromScore(85.00))->toBe(Grade::A)
        ->and(Grade::fromScore(84.99))->toBe(Grade::B)
        ->and(Grade::fromScore(75.00))->toBe(Grade::B)
        ->and(Grade::fromScore(74.99))->toBe(Grade::C)
        ->and(Grade::fromScore(60.00))->toBe(Grade::C)
        ->and(Grade::fromScore(59.99))->toBe(Grade::D)
        ->and(Grade::fromScore(0.00))->toBe(Grade::D)
        ->and(Grade::fromScore(null))->toBeNull();
});

it('blocks hard deleting a category that still has dance classes', function () {
    $category = Category::factory()->create();
    DanceClass::factory()->for($category)->create();

    expect(fn () => $category->forceDelete())->toThrow(QueryException::class);
});

it('computes remaining capacity, auto slugs, schedule time range, and relationships cleanly', function () {
    $category = Category::factory()->create(['name' => 'Kids Special', 'slug' => '']);
    $teacher = User::factory()->teacher()->create();
    $class1 = DanceClass::factory()->for($category)->for($teacher, 'teacher')->capacity(2)->create([
        'name' => 'Ballet Dasar',
        'slug' => '',
    ]);
    $class2 = DanceClass::factory()->for($category)->for($teacher, 'teacher')->create([
        'name' => 'Ballet Dasar',
        'slug' => '',
    ]);

    $schedule = Schedule::factory()->for($class1)->create([
        'day_of_week' => DayOfWeek::Monday,
        'start_time' => '09:00:00',
        'end_time' => '10:30:00',
    ]);

    $student1 = User::factory()->student()->create();
    $student2 = User::factory()->student()->create();
    $admin = User::factory()->superadmin()->create();

    $enrollment1 = Enrollment::factory()->for($student1, 'student')->for($class1)->approved($admin)->create();
    Enrollment::factory()->for($student2, 'student')->for($class1)->pending()->create();
    Assessment::factory()->for($enrollment1)->for($teacher, 'creator')->create(['score' => 90, 'grade' => Grade::A]);

    $loaded = DanceClass::query()->withCount('approvedEnrollments')->findOrFail($class1->id);

    expect($category->slug)->toBe('kids-special')
        ->and($class1->slug)->toBe('ballet-dasar')
        ->and($class2->slug)->toBe('ballet-dasar-2')
        ->and($schedule->day_of_week)->toBe(DayOfWeek::Monday)
        ->and($schedule->day_of_week->label())->toBe('Senin')
        ->and($schedule->time_range)->toBe('09:00 - 10:30')
        ->and($loaded->remaining_capacity)->toBe(1)
        ->and($loaded->isOpenForEnrollment())->toBeTrue()
        ->and($loaded->status)->toBe(ClassStatus::Open)
        ->and($loaded->students)->toHaveCount(1)
        ->and($enrollment1->assessments)->toHaveCount(1);
});

it('runs all seeders idempotently without duplicating records', function () {
    $this->seed([
        SuperadminSeeder::class,
        CategorySeeder::class,
        SystemSettingSeeder::class,
        DemoDataSeeder::class,
    ]);

    $countsFirst = [
        'users' => User::query()->count(),
        'categories' => Category::query()->count(),
        'classes' => DanceClass::query()->count(),
        'schedules' => Schedule::query()->count(),
        'enrollments' => Enrollment::query()->count(),
        'assessments' => Assessment::query()->count(),
        'settings' => SystemSetting::query()->count(),
    ];

    $this->seed([
        SuperadminSeeder::class,
        CategorySeeder::class,
        SystemSettingSeeder::class,
        DemoDataSeeder::class,
    ]);

    expect(User::query()->count())->toBe($countsFirst['users'])
        ->and(Category::query()->count())->toBe(3)
        ->and(DanceClass::query()->count())->toBe(6)
        ->and(Schedule::query()->count())->toBe($countsFirst['schedules'])
        ->and(Enrollment::query()->count())->toBe($countsFirst['enrollments'])
        ->and(Assessment::query()->count())->toBe($countsFirst['assessments'])
        ->and(SystemSetting::query()->count())->toBe(11);
});
