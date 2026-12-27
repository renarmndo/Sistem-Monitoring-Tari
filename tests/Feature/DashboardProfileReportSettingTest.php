<?php

use App\Enums\DayOfWeek;
use App\Models\Assessment;
use App\Models\Category;
use App\Models\DanceClass;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

it('displays accurate KPI counts on Superadmin, Teacher, and Student dashboards', function () {
    $admin = User::factory()->superadmin()->create();
    $teacher = User::factory()->teacher()->create();
    $student1 = User::factory()->student()->create();
    $student2 = User::factory()->student()->create();
    $category = Category::factory()->create(['name' => 'Kids']);

    $openClass = DanceClass::factory()->for($category)->for($teacher, 'teacher')->open()->capacity(10)->create(['name' => 'Ballet Pagi']);
    DanceClass::factory()->for($category)->for($teacher, 'teacher')->archived()->create(['name' => 'Kelas Arsip']);

    Schedule::factory()->for($openClass)->create(['day_of_week' => DayOfWeek::Monday, 'room' => 'Studio Utama']);

    $approved = Enrollment::factory()->for($student1, 'student')->for($openClass)->approved($admin)->create();
    Enrollment::factory()->for($student2, 'student')->for($openClass)->pending()->create();

    Assessment::factory()->for($approved)->for($teacher, 'creator')->create(['score' => 90]);

    // Superadmin dashboard KPIs: 2 students, 1 teacher, 1 active class (excludes archived), 1 pending
    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('kpis', fn (array $kpis): bool => $kpis['total_students'] === 2
            && $kpis['total_teachers'] === 1
            && $kpis['active_classes'] === 1
            && $kpis['pending_enrollments'] === 1);

    // Teacher dashboard KPIs: 2 classes taught (open + archived assigned), 1 active student, 1 weekly session
    $this->actingAs($teacher)
        ->get(route('teacher.dashboard'))
        ->assertOk()
        ->assertViewHas('kpis', fn (array $kpis): bool => $kpis['classes_count'] === 2
            && $kpis['students_count'] === 1
            && $kpis['weekly_sessions'] === 1);

    // Student 1 dashboard KPIs: 1 active class, 0 pending, 1 assessment
    $this->actingAs($student1)
        ->get(route('student.dashboard'))
        ->assertOk()
        ->assertViewHas('kpis', fn (array $kpis): bool => $kpis['active_classes'] === 1
            && $kpis['pending_enrollments'] === 0
            && $kpis['assessments_count'] === 1);
});

it('renders all 5 report tabs and streams UTF-8 BOM CSV exports with accurate headers', function (string $tab, string $expectedHeader) {
    $admin = User::factory()->superadmin()->create();
    $teacher = User::factory()->teacher()->create(['name' => 'Guru Laporan']);
    $student = User::factory()->student()->create(['name' => 'Siswa Laporan']);
    $class = DanceClass::factory()->for($teacher, 'teacher')->create(['name' => 'Kelas Laporan']);
    Schedule::factory()->for($class)->create();
    $enrollment = Enrollment::factory()->for($student, 'student')->for($class)->approved($admin)->create();
    Assessment::factory()->for($enrollment)->for($teacher, 'creator')->create(['score' => 88]);

    $this->actingAs($admin)
        ->get(route('admin.reports.index', ['tab' => $tab]))
        ->assertOk()
        ->assertSee($expectedHeader);

    $response = $this->actingAs($admin)
        ->get(route('admin.reports.export', ['tab' => $tab]));

    $response->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');

    $csv = $response->streamedContent();
    expect(str_starts_with($csv, "\xEF\xBB\xBF"))->toBeTrue()
        ->and($csv)->toContain($expectedHeader);
})->with([
    'students' => ['students', 'Nama Siswa'],
    'teachers' => ['teachers', 'Nama Guru'],
    'classes' => ['classes', 'Nama Kelas'],
    'schedules' => ['schedules', 'Ruangan'],
    'assessments' => ['assessments', 'Predikat'],
]);

it('updates system settings and immediately enforces registration and teacher grading policies', function () {
    $admin = User::factory()->superadmin()->create();
    $teacher = User::factory()->teacher(canInputGrades: true)->create();
    $class = DanceClass::factory()->for($teacher, 'teacher')->create();
    $enrollment = Enrollment::factory()->for($class)->approved($admin)->create();

    $this->actingAs($admin)
        ->put(route('admin.settings.update'), [
            'academy_name' => 'Konservatori Tari Baru',
            'academy_tagline' => 'Tagline Baru',
            'academy_description' => 'Deskripsi baru',
            'academy_address' => 'Jl. Baru 10',
            'academy_email' => 'baru@akademitari.test',
            'academy_phone' => '081299998888',
            'academy_hours' => 'Senin - Jumat',
            'active_period' => 'Semester Genap 2026/2027',
            'allow_teacher_grading' => '0',
            'allow_student_registration' => '0',
        ])
        ->assertRedirect(route('admin.settings.edit'))
        ->assertSessionHas('success');

    // Public landing reflects updated academy name immediately (cache invalidated)
    $this->get(route('public.landing'))
        ->assertOk()
        ->assertSee('Konservatori Tari Baru');

    // Registration is immediately closed for guests (403 on POST)
    auth()->logout();

    $this->post(route('register'), [
        'name' => 'Calon Siswa',
        'email' => 'calon-closed@example.test',
        'phone' => '081234567890',
        'date_of_birth' => '2012-01-01',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertForbidden();

    // Teacher score submission is immediately blocked (403)
    $this->actingAs($teacher)
        ->post(route('teacher.assessments.store'), [
            'enrollment_id' => $enrollment->id,
            'period' => 'Semester Genap 2026/2027',
            'assessment_date' => now()->toDateString(),
            'score' => 90,
        ])
        ->assertForbidden();
});

it('updates user profile with avatar upload and requires valid current password to change password', function () {
    Storage::fake('public');

    $student = User::factory()->student()->create([
        'name' => 'Siswa Awal',
        'email' => 'awal@akademitari.test',
        'password' => 'oldpassword123',
    ]);

    $this->actingAs($student)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Siswa Awal')
        ->assertDontSee('Kembali');

    $this->actingAs($student)
        ->put(route('profile.update'), [
            'name' => 'Siswa Diperbarui',
            'phone' => '081234567891',
            'date_of_birth' => '2013-07-20',
            'address' => 'Bandung',
            'avatar' => UploadedFile::fake()->image('avatar.jpg', 200, 200),
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('success');

    $fresh = $student->fresh();
    expect($fresh->name)->toBe('Siswa Diperbarui')
        ->and($fresh->email)->toBe('awal@akademitari.test')
        ->and($fresh->studentProfile->address)->toBe('Bandung')
        ->and($fresh->avatar_path)->not->toBeNull();

    Storage::disk('public')->assertExists($fresh->avatar_path);

    // Wrong current password rejected
    $this->actingAs($fresh)
        ->from(route('profile.edit'))
        ->put(route('profile.password'), [
            'current_password' => 'salahpassword',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors('current_password', null, 'passwordUpdate');

    // Correct current password updates password
    $this->actingAs($fresh)
        ->put(route('profile.password'), [
            'current_password' => 'oldpassword123',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('success');

    expect(Hash::check('newpassword123', $fresh->fresh()->password))->toBeTrue();
});
