<?php

use App\Enums\EnrollmentStatus;
use App\Models\DanceClass;
use App\Models\Enrollment;
use App\Models\User;

it('shows pending enrollments by default and supports filtering by status tabs', function () {
    $admin = User::factory()->superadmin()->create();
    $studentPending = User::factory()->student()->create(['name' => 'Siswa Menunggu']);
    $studentApproved = User::factory()->student()->create(['name' => 'Siswa Disetujui']);
    $studentRejected = User::factory()->student()->create(['name' => 'Siswa Ditolak']);

    Enrollment::factory()->for($studentPending, 'student')->pending()->create();
    Enrollment::factory()->for($studentApproved, 'student')->approved($admin)->create();
    Enrollment::factory()->for($studentRejected, 'student')->rejected($admin, 'Tidak sesuai usia.')->create();

    $this->actingAs($admin)
        ->get(route('admin.enrollments.index'))
        ->assertOk()
        ->assertSee('Siswa Menunggu')
        ->assertDontSee('Siswa Disetujui')
        ->assertDontSee('Siswa Ditolak');

    $this->actingAs($admin)
        ->get(route('admin.enrollments.index', ['status' => 'approved']))
        ->assertOk()
        ->assertSee('Siswa Disetujui')
        ->assertDontSee('Siswa Menunggu');

    $this->actingAs($admin)
        ->get(route('admin.enrollments.index', ['status' => 'all']))
        ->assertOk()
        ->assertSee('Siswa Menunggu')
        ->assertSee('Siswa Disetujui')
        ->assertSee('Siswa Ditolak');
});

it('approves a pending enrollment and adds the student to the dance class', function () {
    $admin = User::factory()->superadmin()->create();
    $student = User::factory()->student()->create(['name' => 'Rina Putri']);
    $class = DanceClass::factory()->open()->capacity(5)->create(['name' => 'Ballet Kids']);

    $enrollment = Enrollment::factory()
        ->for($student, 'student')
        ->for($class)
        ->pending()
        ->create();

    $this->actingAs($admin)
        ->from(route('admin.enrollments.index'))
        ->patch(route('admin.enrollments.approve', $enrollment))
        ->assertRedirect(route('admin.enrollments.index'))
        ->assertSessionHas('success');

    $fresh = $enrollment->fresh();

    expect($fresh->status)->toBe(EnrollmentStatus::Approved)
        ->and($fresh->verified_by)->toBe($admin->id)
        ->and($fresh->verified_at)->not->toBeNull()
        ->and($fresh->active_lock_key)->toBe(Enrollment::lockKeyFor($student->id, $class->id))
        ->and($class->fresh()->students->pluck('id')->all())->toContain($student->id);
});

it('fails to approve when dance class capacity is already full', function () {
    $admin = User::factory()->superadmin()->create();
    $class = DanceClass::factory()->open()->capacity(1)->create();

    Enrollment::factory()->for($class)->approved($admin)->create();
    $pendingEnrollment = Enrollment::factory()->for($class)->pending()->create();

    $this->actingAs($admin)
        ->from(route('admin.enrollments.index'))
        ->patch(route('admin.enrollments.approve', $pendingEnrollment))
        ->assertRedirect(route('admin.enrollments.index'))
        ->assertSessionHas('error', 'Kapasitas kelas sudah penuh, tidak dapat menyetujui pendaftaran ini.');

    expect($pendingEnrollment->fresh()->status)->toBe(EnrollmentStatus::Pending)
        ->and($pendingEnrollment->fresh()->verified_by)->toBeNull();
});

it('rejects a pending enrollment, clears active_lock_key, and allows student re-enrollment', function () {
    $admin = User::factory()->superadmin()->create();
    $student = User::factory()->student()->create();
    $class = DanceClass::factory()->open()->capacity(10)->create();

    $enrollment = Enrollment::factory()
        ->for($student, 'student')
        ->for($class)
        ->pending()
        ->create();

    $this->actingAs($admin)
        ->from(route('admin.enrollments.index'))
        ->patch(route('admin.enrollments.reject', $enrollment), [
            'rejection_reason' => 'Usia belum memenuhi syarat kategori kelas ini.',
        ])
        ->assertRedirect(route('admin.enrollments.index'))
        ->assertSessionHas('success');

    $fresh = $enrollment->fresh();

    expect($fresh->status)->toBe(EnrollmentStatus::Rejected)
        ->and($fresh->active_lock_key)->toBeNull()
        ->and($fresh->rejection_reason)->toBe('Usia belum memenuhi syarat kategori kelas ini.')
        ->and($fresh->verified_by)->toBe($admin->id)
        ->and($fresh->verified_at)->not->toBeNull();

    // Student can now submit a new enrollment for the same class
    $this->actingAs($student)
        ->post(route('student.enrollments.store'), [
            'dance_class_id' => $class->id,
        ])
        ->assertRedirect(route('student.enrollments.index'))
        ->assertSessionHas('success');
});

it('validates rejection reason minimum length and fails approving or rejecting non-pending enrollments', function () {
    $admin = User::factory()->superadmin()->create();
    $pending = Enrollment::factory()->pending()->create();
    $approved = Enrollment::factory()->approved($admin)->create();
    $rejected = Enrollment::factory()->rejected($admin, 'Sudah ditolak')->create();

    // Too short rejection reason
    $this->actingAs($admin)
        ->from(route('admin.enrollments.index'))
        ->patch(route('admin.enrollments.reject', $pending), ['rejection_reason' => 'No'])
        ->assertRedirect(route('admin.enrollments.index'))
        ->assertSessionHasErrors('rejection_reason', null, 'rejectEnrollment');

    // Approve non-pending fails
    $this->actingAs($admin)
        ->from(route('admin.enrollments.index'))
        ->patch(route('admin.enrollments.approve', $approved))
        ->assertRedirect(route('admin.enrollments.index'))
        ->assertSessionHas('error');

    $this->actingAs($admin)
        ->from(route('admin.enrollments.index'))
        ->patch(route('admin.enrollments.approve', $rejected))
        ->assertRedirect(route('admin.enrollments.index'))
        ->assertSessionHas('error');

    // Reject non-pending fails
    $this->actingAs($admin)
        ->from(route('admin.enrollments.index'))
        ->patch(route('admin.enrollments.reject', $approved), ['rejection_reason' => 'Alasan valid panjang'])
        ->assertRedirect(route('admin.enrollments.index'))
        ->assertSessionHas('error');
});

it('forbids non-admin users from viewing or verifying enrollments', function (string $roleFactory) {
    $user = User::factory()->{$roleFactory}()->create();
    $enrollment = Enrollment::factory()->pending()->create();

    $this->actingAs($user)->get(route('admin.enrollments.index'))->assertForbidden();
    $this->actingAs($user)->patch(route('admin.enrollments.approve', $enrollment))->assertForbidden();
    $this->actingAs($user)->patch(route('admin.enrollments.reject', $enrollment), ['rejection_reason' => 'Alasan tidak sah'])->assertForbidden();
})->with([
    'teacher' => ['teacher'],
    'student' => ['student'],
]);
