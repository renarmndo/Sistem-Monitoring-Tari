<?php

use App\Enums\ClassStatus;
use App\Enums\DayOfWeek;
use App\Enums\EnrollmentStatus;
use App\Enums\Grade;
use App\Models\Assessment;
use App\Models\Category;
use App\Models\DanceClass;
use App\Models\Enrollment;
use App\Models\User;

it('completes the full end-to-end academy workflow from setup through reporting', function () {
    $admin = User::factory()->superadmin()->create([
        'name' => 'Superadmin E2E',
        'email' => 'admin.e2e@akademitari.test',
    ]);

    // 1. Superadmin creates Category, Teacher, DanceClass, and Schedule
    $this->actingAs($admin)
        ->post(route('admin.categories.store'), [
            'name' => 'Kids E2E',
            'age_range' => '6-12 tahun',
            'description' => 'Program tari anak end-to-end.',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.categories.index'));

    $category = Category::query()->where('name', 'Kids E2E')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.teachers.store'), [
            'name' => 'Guru E2E',
            'email' => 'guru.e2e@akademitari.test',
            'phone' => '081211112222',
            'specialization' => 'Ballet Klasik',
            'bio' => 'Pengajar E2E.',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => '1',
            'can_input_grades' => '1',
        ])
        ->assertRedirect(route('admin.teachers.index'));

    $teacher = User::query()->where('email', 'guru.e2e@akademitari.test')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.classes.store'), [
            'name' => 'Ballet Kids E2E',
            'category_id' => $category->id,
            'teacher_id' => $teacher->id,
            'description' => 'Kelas ballet dasar untuk pengujian end-to-end.',
            'capacity' => 10,
            'status' => ClassStatus::Open->value,
        ])
        ->assertRedirect(route('admin.classes.index'));

    $danceClass = DanceClass::query()->where('name', 'Ballet Kids E2E')->firstOrFail();

    $this->actingAs($admin)
        ->post(route('admin.schedules.store'), [
            'dance_class_id' => $danceClass->id,
            'day_of_week' => DayOfWeek::Monday->value,
            'start_time' => '15:00',
            'end_time' => '16:30',
            'period' => 'Semester Ganjil 2026/2027',
            'room' => 'Studio Melati',
        ])
        ->assertRedirect(route('admin.schedules.index'));

    // 2. Guest views Landing Page, registers as Student, and logs in
    auth()->logout();

    $this->get(route('public.landing'))
        ->assertOk()
        ->assertSee('Ballet Kids E2E');

    $this->post(route('register'), [
        'name' => 'Siswa E2E',
        'email' => 'siswa.e2e@akademitari.test',
        'phone' => '081344445555',
        'date_of_birth' => '2015-06-15',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('login'));

    $this->post(route('login'), [
        'email' => 'siswa.e2e@akademitari.test',
        'password' => 'password123',
    ])->assertRedirect(route('student.dashboard'));

    $student = User::query()->where('email', 'siswa.e2e@akademitari.test')->firstOrFail();

    // 3. Student browses class detail and submits enrollment
    $this->actingAs($student)
        ->get(route('student.classes.show', $danceClass))
        ->assertOk()
        ->assertSee('Ballet Kids E2E')
        ->assertSee('Studio Melati');

    $this->actingAs($student)
        ->post(route('student.enrollments.store'), [
            'dance_class_id' => $danceClass->id,
            'student_note' => 'Siap mengikuti latihan rutin.',
        ])
        ->assertRedirect(route('student.enrollments.index'));

    $enrollment = Enrollment::query()
        ->where('student_id', $student->id)
        ->where('dance_class_id', $danceClass->id)
        ->firstOrFail();

    expect($enrollment->status)->toBe(EnrollmentStatus::Pending);

    // 4. Superadmin verifies & approves enrollment
    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Siswa E2E');

    $this->actingAs($admin)
        ->patch(route('admin.enrollments.approve', $enrollment))
        ->assertSessionHas('success');

    expect($enrollment->fresh()->status)->toBe(EnrollmentStatus::Approved);

    // 5. Class and schedule appear automatically on Student & Teacher panels
    $this->actingAs($student)
        ->get(route('student.my-classes.index'))
        ->assertOk()
        ->assertSee('Ballet Kids E2E');

    $this->actingAs($student)
        ->get(route('student.schedules.index'))
        ->assertOk()
        ->assertSee('Studio Melati')
        ->assertSee('15:00 - 16:30');

    $this->actingAs($teacher)
        ->get(route('teacher.classes.show', $danceClass))
        ->assertOk()
        ->assertSee('Siswa E2E');

    $this->actingAs($teacher)
        ->get(route('teacher.students.index'))
        ->assertOk()
        ->assertSee('Siswa E2E');

    // 6. Teacher inputs initial assessment score & notes
    $this->actingAs($teacher)
        ->post(route('teacher.assessments.store'), [
            'enrollment_id' => $enrollment->id,
            'period' => 'Semester Ganjil 2026/2027',
            'assessment_date' => now()->toDateString(),
            'score' => 80,
            'evaluation_notes' => 'Teknik dasar sudah baik.',
            'progress_notes' => 'Perbanyak latihan keseimbangan.',
        ])
        ->assertSessionHas('success');

    $assessment = Assessment::query()->where('enrollment_id', $enrollment->id)->firstOrFail();
    expect($assessment->grade)->toBe(Grade::B)
        ->and($assessment->created_by)->toBe($teacher->id);

    // 7. Superadmin corrects the assessment score
    $this->actingAs($admin)
        ->put(route('admin.assessments.update', $assessment), [
            'period' => 'Semester Ganjil 2026/2027',
            'assessment_date' => now()->toDateString(),
            'score' => 91.5,
            'evaluation_notes' => 'Teknik dasar dan ekspresi sangat baik setelah review pentas.',
            'progress_notes' => 'Siap naik ke kelas menengah.',
        ])
        ->assertRedirect(route('admin.assessments.index'));

    expect($assessment->fresh()->grade)->toBe(Grade::A)
        ->and($assessment->fresh()->updated_by)->toBe($admin->id);

    // 8. Student sees the corrected score and notes
    $this->actingAs($student)
        ->get(route('student.assessments.index'))
        ->assertOk()
        ->assertSee('91.50')
        ->assertSee('Sangat Baik')
        ->assertSee('Teknik dasar dan ekspresi sangat baik setelah review pentas.');

    // 9. Superadmin report & CSV export contain the completed data
    $this->actingAs($admin)
        ->get(route('admin.reports.index', ['tab' => 'assessments']))
        ->assertOk()
        ->assertSee('Siswa E2E')
        ->assertSee('Ballet Kids E2E')
        ->assertSee('91.50');

    $csv = $this->actingAs($admin)
        ->get(route('admin.reports.export', ['tab' => 'assessments']))
        ->assertOk()
        ->streamedContent();

    expect($csv)->toContain('Siswa E2E')
        ->and($csv)->toContain('Ballet Kids E2E')
        ->and($csv)->toContain('91.50');
});
