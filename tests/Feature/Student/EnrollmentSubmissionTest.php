<?php

use App\Enums\EnrollmentStatus;
use App\Models\Category;
use App\Models\DanceClass;
use App\Models\Enrollment;
use App\Models\User;

it('lists open and closed classes in student catalog while hiding archived classes', function () {
    $student = User::factory()->student()->create();
    $kids = Category::factory()->create(['name' => 'Kids', 'slug' => 'kids']);
    $teen = Category::factory()->create(['name' => 'Teen', 'slug' => 'teen']);

    DanceClass::factory()->for($kids)->open()->create(['name' => 'Ballet Kids']);
    DanceClass::factory()->for($teen)->closed()->create(['name' => 'Hip-Hop Ditutup']);
    DanceClass::factory()->for($kids)->archived()->create(['name' => 'Kelas Lama Arsip']);

    $this->actingAs($student)
        ->get(route('student.classes.index'))
        ->assertOk()
        ->assertSee('Ballet Kids')
        ->assertSee('Hip-Hop Ditutup')
        ->assertDontSee('Kelas Lama Arsip')
        ->assertDontSee('Kembali');

    $this->actingAs($student)
        ->get(route('student.classes.index', ['category' => 'kids']))
        ->assertOk()
        ->assertSee('Ballet Kids')
        ->assertDontSee('Hip-Hop Ditutup');
});

it('renders class detail page and returns 404 for archived classes', function () {
    $student = User::factory()->student()->create();
    $openClass = DanceClass::factory()->open()->create(['name' => 'Tari Kontemporer']);
    $archivedClass = DanceClass::factory()->archived()->create(['name' => 'Kelas Arsip']);

    $this->actingAs($student)
        ->get(route('student.classes.show', $openClass))
        ->assertOk()
        ->assertSee('Tari Kontemporer')
        ->assertSee('Ajukan Pendaftaran')
        ->assertDontSee('Kembali');

    $this->actingAs($student)
        ->get(route('student.classes.show', $archivedClass))
        ->assertNotFound();
});

it('submits enrollment successfully and creates pending record with active lock key', function () {
    $student = User::factory()->student()->create();
    $class = DanceClass::factory()->open()->capacity(10)->create(['name' => 'Ballet Dasar']);

    $this->actingAs($student)
        ->post(route('student.enrollments.store'), [
            'dance_class_id' => $class->id,
            'student_note' => 'Ingin belajar dari dasar.',
        ])
        ->assertRedirect(route('student.enrollments.index'))
        ->assertSessionHas('success', 'Pendaftaran untuk kelas Ballet Dasar berhasil dikirim dan menunggu verifikasi.');

    $enrollment = Enrollment::query()->first();

    expect($enrollment)->not->toBeNull()
        ->and($enrollment->status)->toBe(EnrollmentStatus::Pending)
        ->and($enrollment->active_lock_key)->toBe(Enrollment::lockKeyFor($student->id, $class->id))
        ->and($enrollment->student_note)->toBe('Ingin belajar dari dasar.');
});

it('rejects duplicate pending or approved enrollment on the same class', function () {
    $student = User::factory()->student()->create();
    $admin = User::factory()->superadmin()->create();
    $pendingClass = DanceClass::factory()->open()->create();
    $approvedClass = DanceClass::factory()->open()->create();

    Enrollment::factory()->for($student, 'student')->for($pendingClass)->pending()->create();
    Enrollment::factory()->for($student, 'student')->for($approvedClass)->approved($admin)->create();

    $this->actingAs($student)
        ->from(route('student.classes.show', $pendingClass))
        ->post(route('student.enrollments.store'), ['dance_class_id' => $pendingClass->id])
        ->assertRedirect(route('student.classes.show', $pendingClass))
        ->assertSessionHas('error', 'Anda sudah memiliki pendaftaran aktif di kelas ini.');

    $this->actingAs($student)
        ->from(route('student.classes.show', $approvedClass))
        ->post(route('student.enrollments.store'), ['dance_class_id' => $approvedClass->id])
        ->assertRedirect(route('student.classes.show', $approvedClass))
        ->assertSessionHas('error', 'Anda sudah memiliki pendaftaran aktif di kelas ini.');
});

it('allows re-enrollment after a previous enrollment was rejected', function () {
    $student = User::factory()->student()->create();
    $admin = User::factory()->superadmin()->create();
    $class = DanceClass::factory()->open()->create(['name' => 'Hip-Hop Remaja']);

    Enrollment::factory()
        ->for($student, 'student')
        ->for($class)
        ->rejected($admin, 'Dokumen kurang lengkap.')
        ->create();

    $this->actingAs($student)
        ->post(route('student.enrollments.store'), [
            'dance_class_id' => $class->id,
            'student_note' => 'Pengajuan ulang.',
        ])
        ->assertRedirect(route('student.enrollments.index'))
        ->assertSessionHas('success');

    expect(Enrollment::query()->where('student_id', $student->id)->where('dance_class_id', $class->id)->count())->toBe(2)
        ->and(Enrollment::query()->where('student_id', $student->id)->where('status', EnrollmentStatus::Pending->value)->count())->toBe(1);
});

it('rejects enrollment when class is full or closed', function () {
    $student = User::factory()->student()->create();
    $admin = User::factory()->superadmin()->create();

    $fullClass = DanceClass::factory()->open()->capacity(1)->create();
    Enrollment::factory()->for($fullClass)->approved($admin)->create();

    $closedClass = DanceClass::factory()->closed()->capacity(10)->create();

    $this->actingAs($student)
        ->from(route('student.classes.show', $fullClass))
        ->post(route('student.enrollments.store'), ['dance_class_id' => $fullClass->id])
        ->assertRedirect(route('student.classes.show', $fullClass))
        ->assertSessionHas('error', 'Kuota kelas sudah penuh.');

    $this->actingAs($student)
        ->from(route('student.classes.show', $closedClass))
        ->post(route('student.enrollments.store'), ['dance_class_id' => $closedClass->id])
        ->assertRedirect(route('student.classes.show', $closedClass))
        ->assertSessionHas('error', 'Pendaftaran untuk kelas ini sedang ditutup.');
});

it('isolates enrollment status page so a student cannot view other students enrollments', function () {
    $studentA = User::factory()->student()->create();
    $studentB = User::factory()->student()->create();
    $classA = DanceClass::factory()->open()->create(['name' => 'Kelas Milik A']);
    $classB = DanceClass::factory()->open()->create(['name' => 'Kelas Milik B']);

    Enrollment::factory()->for($studentA, 'student')->for($classA)->pending()->create();
    Enrollment::factory()->for($studentB, 'student')->for($classB)->pending()->create();

    $this->actingAs($studentA)
        ->get(route('student.enrollments.index'))
        ->assertOk()
        ->assertSee('Kelas Milik A')
        ->assertDontSee('Kelas Milik B');
});
