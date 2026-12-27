<?php

use App\Enums\Grade;
use App\Models\Assessment;
use App\Models\DanceClass;
use App\Models\Enrollment;
use App\Models\SystemSetting;
use App\Models\User;

it('automatically computes grade from numeric score on save', function () {
    $teacher = User::factory()->teacher()->create();
    $admin = User::factory()->superadmin()->create();
    $class = DanceClass::factory()->for($teacher, 'teacher')->create();
    $enrollment = Enrollment::factory()->for($class)->approved($admin)->create();

    $a = Assessment::query()->create([
        'enrollment_id' => $enrollment->id,
        'period' => 'Semester Ganjil 2026/2027',
        'assessment_date' => now()->toDateString(),
        'score' => 88.5,
        'created_by' => $teacher->id,
    ]);

    $d = Assessment::query()->create([
        'enrollment_id' => $enrollment->id,
        'period' => 'Semester Ganjil 2026/2027',
        'assessment_date' => now()->toDateString(),
        'score' => 55,
        'created_by' => $teacher->id,
    ]);

    expect($a->fresh()->grade)->toBe(Grade::A)
        ->and($d->fresh()->grade)->toBe(Grade::D);
});

it('allows teacher with grading permission to input and update scores for own approved students', function () {
    $admin = User::factory()->superadmin()->create();
    $teacher = User::factory()->teacher(canInputGrades: true)->create();
    $class = DanceClass::factory()->for($teacher, 'teacher')->create();
    $student = User::factory()->student()->create();
    $enrollment = Enrollment::factory()->for($student, 'student')->for($class)->approved($admin)->create();

    $this->actingAs($teacher)
        ->get(route('teacher.assessments.index'))
        ->assertOk()
        ->assertDontSee('Akses input nilai saat ini dinonaktifkan');

    $this->actingAs($teacher)
        ->post(route('teacher.assessments.store'), [
            'enrollment_id' => $enrollment->id,
            'period' => 'Semester Ganjil 2026/2027',
            'assessment_date' => now()->toDateString(),
            'score' => 86,
            'evaluation_notes' => 'Gerakan sangat rapi.',
            'progress_notes' => 'Lanjutkan latihan tempo cepat.',
        ])
        ->assertSessionHas('success');

    $assessment = Assessment::query()->firstOrFail();
    expect((float) $assessment->score)->toBe(86.0)
        ->and($assessment->grade)->toBe(Grade::A)
        ->and($assessment->created_by)->toBe($teacher->id);

    $this->actingAs($teacher)
        ->put(route('teacher.assessments.update', $assessment), [
            'period' => 'Semester Ganjil 2026/2027',
            'assessment_date' => now()->toDateString(),
            'score' => 78,
            'evaluation_notes' => 'Catatan diperbarui.',
        ])
        ->assertSessionHas('success');

    expect($assessment->fresh()->grade)->toBe(Grade::B)
        ->and($assessment->fresh()->updated_by)->toBe($teacher->id);
});

it('forbids teacher without can_input_grades from submitting score (403) while still allowing evaluation notes', function () {
    $admin = User::factory()->superadmin()->create();
    $teacher = User::factory()->teacher(canInputGrades: false)->create();
    $class = DanceClass::factory()->for($teacher, 'teacher')->create();
    $enrollment = Enrollment::factory()->for($class)->approved($admin)->create();

    $this->actingAs($teacher)
        ->get(route('teacher.assessments.index'))
        ->assertOk()
        ->assertSee('Akses input nilai saat ini dinonaktifkan oleh Administrator.');

    // Submitting score -> 403
    $this->actingAs($teacher)
        ->post(route('teacher.assessments.store'), [
            'enrollment_id' => $enrollment->id,
            'period' => 'Semester Ganjil 2026/2027',
            'assessment_date' => now()->toDateString(),
            'score' => 90,
            'evaluation_notes' => 'Mencoba kirim skor.',
        ])
        ->assertForbidden();

    // Submitting evaluation notes without score -> succeeds
    $this->actingAs($teacher)
        ->post(route('teacher.assessments.store'), [
            'enrollment_id' => $enrollment->id,
            'period' => 'Semester Ganjil 2026/2027',
            'assessment_date' => now()->toDateString(),
            'evaluation_notes' => 'Perkembangan kelenturan membaik.',
            'progress_notes' => 'Pertahankan pemanasan rutin.',
        ])
        ->assertSessionHas('success');

    $assessment = Assessment::query()->firstOrFail();
    expect($assessment->score)->toBeNull()
        ->and($assessment->grade)->toBeNull()
        ->and($assessment->evaluation_notes)->toBe('Perkembangan kelenturan membaik.');
});

it('blocks all teachers from submitting score when global allow_teacher_grading is disabled', function () {
    SystemSetting::query()->create([
        'key' => 'allow_teacher_grading',
        'value' => '0',
        'group' => 'policy',
        'type' => 'boolean',
    ]);

    $admin = User::factory()->superadmin()->create();
    $teacher = User::factory()->teacher(canInputGrades: true)->create();
    $class = DanceClass::factory()->for($teacher, 'teacher')->create();
    $enrollment = Enrollment::factory()->for($class)->approved($admin)->create();

    $this->actingAs($teacher)
        ->post(route('teacher.assessments.store'), [
            'enrollment_id' => $enrollment->id,
            'period' => 'Semester Ganjil 2026/2027',
            'assessment_date' => now()->toDateString(),
            'score' => 88,
        ])
        ->assertForbidden();
});

it('forbids teacher from grading students in another teachers class or unapproved enrollments', function () {
    $admin = User::factory()->superadmin()->create();
    $teacherA = User::factory()->teacher(canInputGrades: true)->create();
    $teacherB = User::factory()->teacher(canInputGrades: true)->create();

    $classA = DanceClass::factory()->for($teacherA, 'teacher')->create();
    $classB = DanceClass::factory()->for($teacherB, 'teacher')->create();

    $otherTeacherEnrollment = Enrollment::factory()->for($classB)->approved($admin)->create();
    $pendingEnrollment = Enrollment::factory()->for($classA)->pending()->create();

    $this->actingAs($teacherA)
        ->post(route('teacher.assessments.store'), [
            'enrollment_id' => $otherTeacherEnrollment->id,
            'period' => 'Semester Ganjil 2026/2027',
            'assessment_date' => now()->toDateString(),
            'score' => 80,
        ])
        ->assertForbidden();

    $this->actingAs($teacherA)
        ->post(route('teacher.assessments.store'), [
            'enrollment_id' => $pendingEnrollment->id,
            'period' => 'Semester Ganjil 2026/2027',
            'assessment_date' => now()->toDateString(),
            'score' => 80,
        ])
        ->assertForbidden();
});

it('allows superadmin to fetch class students, create, correct with updated_by, and delete assessments', function () {
    $admin = User::factory()->superadmin()->create();
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->student()->create(['name' => 'Rina Putri']);
    $class = DanceClass::factory()->for($teacher, 'teacher')->create();
    $enrollment = Enrollment::factory()->for($student, 'student')->for($class)->approved($admin)->create();

    // JSON dependent students endpoint
    $this->actingAs($admin)
        ->getJson(route('admin.assessments.students', $class))
        ->assertOk()
        ->assertJsonFragment(['enrollment_id' => $enrollment->id, 'student_name' => 'Rina Putri']);

    // Create
    $this->actingAs($admin)
        ->post(route('admin.assessments.store'), [
            'enrollment_id' => $enrollment->id,
            'period' => 'Semester Ganjil 2026/2027',
            'assessment_date' => now()->toDateString(),
            'score' => 70,
            'evaluation_notes' => 'Nilai awal.',
        ])
        ->assertRedirect(route('admin.assessments.index'))
        ->assertSessionHas('success');

    $assessment = Assessment::query()->firstOrFail();
    expect($assessment->created_by)->toBe($admin->id)
        ->and($assessment->grade)->toBe(Grade::C);

    // Correct (update fills updated_by)
    $this->actingAs($admin)
        ->put(route('admin.assessments.update', $assessment), [
            'period' => 'Semester Ganjil 2026/2027',
            'assessment_date' => now()->toDateString(),
            'score' => 92,
            'evaluation_notes' => 'Nilai setelah koreksi.',
        ])
        ->assertRedirect(route('admin.assessments.index'))
        ->assertSessionHas('success');

    expect($assessment->fresh()->updated_by)->toBe($admin->id)
        ->and($assessment->fresh()->grade)->toBe(Grade::A);

    // Delete
    $this->actingAs($admin)
        ->delete(route('admin.assessments.destroy', $assessment))
        ->assertRedirect(route('admin.assessments.index'))
        ->assertSessionHas('success');

    expect(Assessment::query()->count())->toBe(0);
});

it('shows students only their own assessments on student assessments page', function () {
    $admin = User::factory()->superadmin()->create();
    $teacher = User::factory()->teacher()->create();
    $studentA = User::factory()->student()->create();
    $studentB = User::factory()->student()->create();

    $class = DanceClass::factory()->for($teacher, 'teacher')->create(['name' => 'Ballet Pemula']);
    $enrollmentA = Enrollment::factory()->for($studentA, 'student')->for($class)->approved($admin)->create();
    $enrollmentB = Enrollment::factory()->for($studentB, 'student')->for($class)->approved($admin)->create();

    Assessment::factory()->for($enrollmentA)->for($teacher, 'creator')->create([
        'score' => 89,
        'evaluation_notes' => 'Catatan khusus Siswa A',
    ]);
    Assessment::factory()->for($enrollmentB)->for($teacher, 'creator')->create([
        'score' => 72,
        'evaluation_notes' => 'Catatan rahasia Siswa B',
    ]);

    $this->actingAs($studentA)
        ->get(route('student.assessments.index'))
        ->assertOk()
        ->assertSee('89.00')
        ->assertSee('Catatan khusus Siswa A')
        ->assertDontSee('Catatan rahasia Siswa B')
        ->assertDontSee('Kembali');
});
