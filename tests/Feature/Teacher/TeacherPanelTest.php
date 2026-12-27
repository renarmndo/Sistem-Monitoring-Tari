<?php

use App\Enums\DayOfWeek;
use App\Models\DanceClass;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\User;

it('shows only own classes to a teacher and forbids viewing another teachers class detail (403)', function () {
    $teacherA = User::factory()->teacher()->create();
    $teacherB = User::factory()->teacher()->create();
    $admin = User::factory()->superadmin()->create();

    $classA = DanceClass::factory()->for($teacherA, 'teacher')->create(['name' => 'Kelas Milik Guru A']);
    $classB = DanceClass::factory()->for($teacherB, 'teacher')->create(['name' => 'Kelas Milik Guru B']);

    $approvedStudent = User::factory()->student()->create(['name' => 'Siswa Aktif A']);
    $pendingStudent = User::factory()->student()->create(['name' => 'Siswa Pending A']);

    Enrollment::factory()->for($approvedStudent, 'student')->for($classA)->approved($admin)->create();
    Enrollment::factory()->for($pendingStudent, 'student')->for($classA)->pending()->create();

    // Teacher A index only shows own class
    $this->actingAs($teacherA)
        ->get(route('teacher.classes.index'))
        ->assertOk()
        ->assertSee('Kelas Milik Guru A')
        ->assertDontSee('Kelas Milik Guru B')
        ->assertDontSee('Kembali');

    // Teacher A can view own class detail and sees only approved student
    $this->actingAs($teacherA)
        ->get(route('teacher.classes.show', $classA))
        ->assertOk()
        ->assertSee('Kelas Milik Guru A')
        ->assertSee('Siswa Aktif A')
        ->assertDontSee('Siswa Pending A')
        ->assertDontSee('Kembali');

    // Teacher A cannot view Teacher B's class detail -> 403
    $this->actingAs($teacherA)
        ->get(route('teacher.classes.show', $classB))
        ->assertForbidden();
});

it('scopes teacher schedules to own classes and filters by day and period', function () {
    $teacherA = User::factory()->teacher()->create();
    $teacherB = User::factory()->teacher()->create();

    $classA = DanceClass::factory()->for($teacherA, 'teacher')->create(['name' => 'Ballet Guru A']);
    $classB = DanceClass::factory()->for($teacherB, 'teacher')->create(['name' => 'Hip-Hop Guru B']);

    Schedule::factory()->for($classA)->create([
        'day_of_week' => DayOfWeek::Monday,
        'period' => 'Semester Ganjil 2026/2027',
        'room' => 'Studio Senin',
    ]);
    Schedule::factory()->for($classA)->create([
        'day_of_week' => DayOfWeek::Thursday,
        'period' => 'Semester Genap 2026/2027',
        'room' => 'Studio Kamis',
    ]);
    Schedule::factory()->for($classB)->create([
        'day_of_week' => DayOfWeek::Monday,
        'period' => 'Semester Ganjil 2026/2027',
        'room' => 'Studio Guru B',
    ]);

    $this->actingAs($teacherA)
        ->get(route('teacher.schedules.index'))
        ->assertOk()
        ->assertSee('Studio Senin')
        ->assertSee('Studio Kamis')
        ->assertDontSee('Studio Guru B');

    $this->actingAs($teacherA)
        ->get(route('teacher.schedules.index', ['day_of_week' => DayOfWeek::Monday->value]))
        ->assertOk()
        ->assertSee('Studio Senin')
        ->assertDontSee('Studio Kamis')
        ->assertDontSee('Studio Guru B');
});

it('lists only approved students from teachers own classes even when filtering by another teachers class', function () {
    $admin = User::factory()->superadmin()->create();
    $teacherA = User::factory()->teacher()->create();
    $teacherB = User::factory()->teacher()->create();

    $classA = DanceClass::factory()->for($teacherA, 'teacher')->create(['name' => 'Kelas A']);
    $classB = DanceClass::factory()->for($teacherB, 'teacher')->create(['name' => 'Kelas B']);

    $studentApprovedA = User::factory()->student()->create(['name' => 'Rina Approved']);
    $studentPendingA = User::factory()->student()->create(['name' => 'Dika Pending']);
    $studentRejectedA = User::factory()->student()->create(['name' => 'Tono Rejected']);
    $studentApprovedB = User::factory()->student()->create(['name' => 'Sinta Guru B']);

    Enrollment::factory()->for($studentApprovedA, 'student')->for($classA)->approved($admin)->create();
    Enrollment::factory()->for($studentPendingA, 'student')->for($classA)->pending()->create();
    Enrollment::factory()->for($studentRejectedA, 'student')->for($classA)->rejected($admin, 'Ditolak')->create();
    Enrollment::factory()->for($studentApprovedB, 'student')->for($classB)->approved($admin)->create();

    $this->actingAs($teacherA)
        ->get(route('teacher.students.index'))
        ->assertOk()
        ->assertSee('Rina Approved')
        ->assertDontSee('Dika Pending')
        ->assertDontSee('Tono Rejected')
        ->assertDontSee('Sinta Guru B');

    // Attempting to filter by Teacher B's class ID must not leak Teacher B's students
    $this->actingAs($teacherA)
        ->get(route('teacher.students.index', ['dance_class_id' => $classB->id]))
        ->assertOk()
        ->assertDontSee('Sinta Guru B')
        ->assertDontSee('Rina Approved');
});

it('forbids non-teacher roles from accessing teacher panel routes', function (string $roleFactory) {
    $user = User::factory()->{$roleFactory}()->create();
    $class = DanceClass::factory()->create();

    $this->actingAs($user)->get(route('teacher.classes.index'))->assertForbidden();
    $this->actingAs($user)->get(route('teacher.classes.show', $class))->assertForbidden();
    $this->actingAs($user)->get(route('teacher.schedules.index'))->assertForbidden();
    $this->actingAs($user)->get(route('teacher.students.index'))->assertForbidden();
})->with([
    'student' => ['student'],
    'superadmin' => ['superadmin'],
]);
