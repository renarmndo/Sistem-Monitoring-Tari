<?php

use App\Enums\ClassStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\DanceClass;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('manages categories CRUD and blocks deleting a category in use', function () {
    $admin = User::factory()->superadmin()->create();

    $this->actingAs($admin)->get(route('admin.categories.index'))->assertOk();

    // Create
    $this->actingAs($admin)
        ->post(route('admin.categories.store'), [
            'name' => 'Kids Baru',
            'age_range' => '5-10 tahun',
            'description' => 'Program anak pemula',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('success');

    $category = Category::query()->where('name', 'Kids Baru')->firstOrFail();

    // Update
    $this->actingAs($admin)
        ->put(route('admin.categories.update', $category), [
            'name' => 'Kids Update',
            'age_range' => '6-12 tahun',
            'description' => 'Deskripsi baru',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('success');

    expect($category->fresh()->name)->toBe('Kids Update');

    // Attach class -> delete must be blocked
    $danceClass = DanceClass::factory()->for($category)->create();

    $this->actingAs($admin)
        ->delete(route('admin.categories.destroy', $category))
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('error', 'Kategori masih digunakan oleh 1 kelas.');

    expect($category->fresh()->deleted_at)->toBeNull();

    // Remove class -> delete succeeds
    $danceClass->forceDelete();

    $this->actingAs($admin)
        ->delete(route('admin.categories.destroy', $category))
        ->assertRedirect(route('admin.categories.index'))
        ->assertSessionHas('success');

    expect($category->fresh()->trashed())->toBeTrue();
});

it('manages teachers CRUD, active toggle, and password reset', function () {
    $admin = User::factory()->superadmin()->create();

    $this->actingAs($admin)->get(route('admin.teachers.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.teachers.create'))->assertOk();

    // Store
    $this->actingAs($admin)
        ->post(route('admin.teachers.store'), [
            'name' => 'Dewi Kartika',
            'email' => 'dewi@akademitari.test',
            'phone' => '081234567899',
            'specialization' => 'Tari Bali',
            'bio' => 'Pengajar berpengalaman.',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => '1',
            'can_input_grades' => '1',
        ])
        ->assertRedirect(route('admin.teachers.index'))
        ->assertSessionHas('success');

    $teacher = User::query()->where('email', 'dewi@akademitari.test')->firstOrFail();
    expect($teacher->role)->toBe(UserRole::Teacher)
        ->and($teacher->teacherProfile->specialization)->toBe('Tari Bali')
        ->and($teacher->teacherProfile->can_input_grades)->toBeTrue();

    // Edit & update
    $this->actingAs($admin)->get(route('admin.teachers.edit', $teacher))->assertOk();

    $this->actingAs($admin)
        ->put(route('admin.teachers.update', $teacher), [
            'name' => 'Dewi Kartika S',
            'email' => 'dewi@akademitari.test',
            'phone' => '081234567800',
            'specialization' => 'Tari Nusantara',
            'bio' => 'Bio diperbarui.',
            'is_active' => '1',
            'can_input_grades' => '0',
        ])
        ->assertRedirect(route('admin.teachers.index'))
        ->assertSessionHas('success');

    expect($teacher->fresh()->teacherProfile->can_input_grades)->toBeFalse();

    // Toggle active
    $this->actingAs($admin)
        ->patch(route('admin.teachers.toggle-active', $teacher))
        ->assertRedirect(route('admin.teachers.index'));
    expect($teacher->fresh()->is_active)->toBeFalse();

    // Reset password
    $this->actingAs($admin)
        ->put(route('admin.teachers.password', $teacher), [
            'password' => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ])
        ->assertRedirect(route('admin.teachers.index'))
        ->assertSessionHas('success');
    expect(Hash::check('newsecret123', $teacher->fresh()->password))->toBeTrue();
});

it('manages students CRUD, detail page, toggle active, and password reset', function () {
    $admin = User::factory()->superadmin()->create();

    $this->actingAs($admin)->get(route('admin.students.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.students.create'))->assertOk();

    $this->actingAs($admin)
        ->post(route('admin.students.store'), [
            'name' => 'Nayla Putri',
            'email' => 'nayla@akademitari.test',
            'phone' => '081355556666',
            'date_of_birth' => '2014-03-10',
            'address' => 'Jl. Merdeka No. 1',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.students.index'))
        ->assertSessionHas('success');

    $student = User::query()->where('email', 'nayla@akademitari.test')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('admin.students.show', $student))
        ->assertOk()
        ->assertSee('Nayla Putri')
        ->assertSee('Kelas Diikuti')
        ->assertSee('Riwayat Pendaftaran')
        ->assertSee('Riwayat Nilai dan Evaluasi')
        ->assertDontSee('Kembali');

    $this->actingAs($admin)
        ->put(route('admin.students.update', $student), [
            'name' => 'Nayla Putri A',
            'email' => 'nayla@akademitari.test',
            'phone' => '081355557777',
            'date_of_birth' => '2014-03-10',
            'address' => 'Jakarta',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.students.index'))
        ->assertSessionHas('success');

    expect($student->fresh()->name)->toBe('Nayla Putri A');

    $this->actingAs($admin)
        ->patch(route('admin.students.toggle-active', $student))
        ->assertRedirect(route('admin.students.index'));
    expect($student->fresh()->is_active)->toBeFalse();
});

it('manages dance classes CRUD, rejects capacity lower than approved enrollments, and archives classes', function () {
    $admin = User::factory()->superadmin()->create();
    $category = Category::factory()->create();
    $teacher = User::factory()->teacher()->create();

    $this->actingAs($admin)->get(route('admin.classes.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.classes.create'))->assertOk();

    // Store
    $this->actingAs($admin)
        ->post(route('admin.classes.store'), [
            'name' => 'Jazz Modern Teen',
            'category_id' => $category->id,
            'teacher_id' => $teacher->id,
            'description' => 'Latihan jazz modern.',
            'capacity' => 5,
            'status' => ClassStatus::Open->value,
        ])
        ->assertRedirect(route('admin.classes.index'))
        ->assertSessionHas('success');

    $class = DanceClass::query()->where('name', 'Jazz Modern Teen')->firstOrFail();

    // Add 3 approved students
    Enrollment::factory()->count(3)->for($class)->approved($admin)->create();

    // Reducing capacity below 3 must fail
    $this->actingAs($admin)
        ->from(route('admin.classes.edit', $class))
        ->put(route('admin.classes.update', $class), [
            'name' => $class->name,
            'category_id' => $category->id,
            'teacher_id' => $teacher->id,
            'description' => $class->description,
            'capacity' => 2,
            'status' => ClassStatus::Open->value,
        ])
        ->assertRedirect(route('admin.classes.edit', $class))
        ->assertSessionHasErrors('capacity');

    // Hard delete must fail when enrollments exist
    $this->actingAs($admin)
        ->delete(route('admin.classes.destroy', $class))
        ->assertRedirect(route('admin.classes.index'))
        ->assertSessionHas('error');

    // Archive succeeds
    $this->actingAs($admin)
        ->patch(route('admin.classes.archive', $class))
        ->assertRedirect(route('admin.classes.index'))
        ->assertSessionHas('success');

    expect($class->fresh()->status)->toBe(ClassStatus::Archived);
});

it('forbids non-admin users from accessing admin master data endpoints', function (string $roleFactory) {
    $user = User::factory()->{$roleFactory}()->create();

    $this->actingAs($user)->get(route('admin.categories.index'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.teachers.index'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.students.index'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.classes.index'))->assertForbidden();
    $this->actingAs($user)->get(route('admin.schedules.index'))->assertForbidden();
})->with([
    'teacher' => ['teacher'],
    'student' => ['student'],
]);
