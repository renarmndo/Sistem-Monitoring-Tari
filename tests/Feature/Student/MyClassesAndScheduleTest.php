<?php

use App\Enums\DayOfWeek;
use App\Models\DanceClass;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\User;

it('hides pending and rejected enrollments from my classes and student schedules', function () {
    $admin = User::factory()->superadmin()->create();
    $student = User::factory()->student()->create();
    $pendingClass = DanceClass::factory()->open()->create(['name' => 'Kelas Pending']);
    $rejectedClass = DanceClass::factory()->open()->create(['name' => 'Kelas Ditolak']);

    Schedule::factory()->for($pendingClass)->create(['day_of_week' => DayOfWeek::Monday, 'room' => 'Studio Pending']);
    Schedule::factory()->for($rejectedClass)->create(['day_of_week' => DayOfWeek::Tuesday, 'room' => 'Studio Ditolak']);

    Enrollment::factory()->for($student, 'student')->for($pendingClass)->pending()->create();
    Enrollment::factory()->for($student, 'student')->for($rejectedClass)->rejected($admin, 'Tidak sesuai')->create();

    $this->actingAs($student)
        ->get(route('student.my-classes.index'))
        ->assertOk()
        ->assertDontSee('Kelas Pending')
        ->assertDontSee('Kelas Ditolak')
        ->assertSee('Lihat Daftar Kelas')
        ->assertDontSee('Kembali');

    $this->actingAs($student)
        ->get(route('student.schedules.index'))
        ->assertOk()
        ->assertDontSee('Studio Pending')
        ->assertDontSee('Studio Ditolak')
        ->assertDontSee('Kembali');
});

it('automatically displays class and schedules in student panels immediately after admin approval (BR-08)', function () {
    $admin = User::factory()->superadmin()->create();
    $student = User::factory()->student()->create();
    $class = DanceClass::factory()->open()->capacity(10)->create(['name' => 'Ballet Kids Aktif']);

    Schedule::factory()->for($class)->create([
        'day_of_week' => DayOfWeek::Wednesday,
        'start_time' => '15:00:00',
        'end_time' => '16:30:00',
        'period' => 'Semester Ganjil 2026/2027',
        'room' => 'Studio Anggrek',
    ]);

    // Student submits enrollment (and consumes flash redirect on enrollments page)
    $this->actingAs($student)->post(route('student.enrollments.store'), [
        'dance_class_id' => $class->id,
    ])->assertRedirect(route('student.enrollments.index'));

    $this->actingAs($student)->get(route('student.enrollments.index'))->assertOk();

    $enrollment = Enrollment::query()->firstOrFail();

    // Still not visible before approval
    $this->actingAs($student)
        ->get(route('student.my-classes.index'))
        ->assertOk()
        ->assertSee('Anda belum mengikuti kelas tari aktif')
        ->assertDontSee('Ballet Kids Aktif');
    $this->actingAs($student)
        ->get(route('student.schedules.index'))
        ->assertOk()
        ->assertDontSee('Studio Anggrek');

    // Admin approves
    $this->actingAs($admin)->patch(route('admin.enrollments.approve', $enrollment))->assertSessionHas('success');

    // Immediately appears in My Classes and Schedules
    $this->actingAs($student)
        ->get(route('student.my-classes.index'))
        ->assertOk()
        ->assertSee('Ballet Kids Aktif')
        ->assertSee('Rabu')
        ->assertSee('15:00 - 16:30');

    $this->actingAs($student)
        ->get(route('student.schedules.index'))
        ->assertOk()
        ->assertSee('Rabu')
        ->assertSee('Ballet Kids Aktif')
        ->assertSee('Studio Anggrek')
        ->assertSee('15:00 - 16:30');
});

it('filters student schedules by class and period and isolates students', function () {
    $admin = User::factory()->superadmin()->create();
    $studentA = User::factory()->student()->create();
    $studentB = User::factory()->student()->create();

    $class1 = DanceClass::factory()->open()->create(['name' => 'Kelas Pertama']);
    $class2 = DanceClass::factory()->open()->create(['name' => 'Kelas Kedua']);
    $otherStudentClass = DanceClass::factory()->open()->create(['name' => 'Kelas Milik Siswa B']);

    Schedule::factory()->for($class1)->create([
        'day_of_week' => DayOfWeek::Monday,
        'period' => 'Semester Ganjil 2026/2027',
        'room' => 'Studio 1',
    ]);
    Schedule::factory()->for($class2)->create([
        'day_of_week' => DayOfWeek::Friday,
        'period' => 'Semester Genap 2026/2027',
        'room' => 'Studio 2',
    ]);
    Schedule::factory()->for($otherStudentClass)->create([
        'day_of_week' => DayOfWeek::Saturday,
        'period' => 'Semester Ganjil 2026/2027',
        'room' => 'Studio Rahasia',
    ]);

    Enrollment::factory()->for($studentA, 'student')->for($class1)->approved($admin)->create();
    Enrollment::factory()->for($studentA, 'student')->for($class2)->approved($admin)->create();
    Enrollment::factory()->for($studentB, 'student')->for($otherStudentClass)->approved($admin)->create();

    $this->actingAs($studentA)
        ->get(route('student.schedules.index', ['dance_class_id' => $class1->id]))
        ->assertOk()
        ->assertSee('Studio 1')
        ->assertDontSee('Studio 2')
        ->assertDontSee('Studio Rahasia');

    $this->actingAs($studentA)
        ->get(route('student.schedules.index', ['period' => 'Semester Genap 2026/2027']))
        ->assertOk()
        ->assertSee('Studio 2')
        ->assertDontSee('Studio 1');
});
