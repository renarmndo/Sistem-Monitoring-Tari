<?php

use App\Enums\DayOfWeek;
use App\Models\DanceClass;
use App\Models\Schedule;
use App\Models\User;

it('rejects room conflicts case-insensitively and with extra spaces', function () {
    $admin = User::factory()->superadmin()->create();
    $classA = DanceClass::factory()->create(['name' => 'Ballet Kids']);
    $classB = DanceClass::factory()->create(['name' => 'Hip-Hop Teen']);

    Schedule::factory()->for($classA)->create([
        'day_of_week' => DayOfWeek::Monday,
        'start_time' => '09:00:00',
        'end_time' => '10:30:00',
        'period' => 'Semester Ganjil 2026/2027',
        'room' => 'Studio A',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.schedules.index'))
        ->post(route('admin.schedules.store'), [
            'dance_class_id' => $classB->id,
            'day_of_week' => DayOfWeek::Monday->value,
            'start_time' => '10:00',
            'end_time' => '11:30',
            'period' => 'Semester Ganjil 2026/2027',
            'room' => '  studio a  ',
        ])
        ->assertRedirect(route('admin.schedules.index'))
        ->assertSessionHasErrors('room', null, 'schedule');

    expect(session('errors')->getBag('schedule')->first('room'))
        ->toContain('Bentrok ruangan')
        ->toContain('Ballet Kids');
});

it('rejects teacher conflicts across different rooms on overlapping times', function () {
    $admin = User::factory()->superadmin()->create();
    $teacher = User::factory()->teacher()->create(['name' => 'Budi Santoso']);
    $classA = DanceClass::factory()->for($teacher, 'teacher')->create(['name' => 'Kelas Tari A']);
    $classB = DanceClass::factory()->for($teacher, 'teacher')->create(['name' => 'Kelas Tari B']);

    Schedule::factory()->for($classA)->create([
        'day_of_week' => DayOfWeek::Tuesday,
        'start_time' => '14:00:00',
        'end_time' => '15:30:00',
        'period' => 'Semester Ganjil 2026/2027',
        'room' => 'Studio A',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.schedules.index'))
        ->post(route('admin.schedules.store'), [
            'dance_class_id' => $classB->id,
            'day_of_week' => DayOfWeek::Tuesday->value,
            'start_time' => '15:00',
            'end_time' => '16:30',
            'period' => 'Semester Ganjil 2026/2027',
            'room' => 'Studio B',
        ])
        ->assertRedirect(route('admin.schedules.index'))
        ->assertSessionHasErrors('dance_class_id', null, 'schedule');

    expect(session('errors')->getBag('schedule')->first('dance_class_id'))
        ->toContain('Bentrok guru')
        ->toContain('Budi Santoso')
        ->toContain('Kelas Tari A');
});

it('allows adjacent schedules meeting exactly at the boundary time', function () {
    $admin = User::factory()->superadmin()->create();
    $teacher = User::factory()->teacher()->create();
    $classA = DanceClass::factory()->for($teacher, 'teacher')->create();
    $classB = DanceClass::factory()->for($teacher, 'teacher')->create();

    Schedule::factory()->for($classA)->create([
        'day_of_week' => DayOfWeek::Wednesday,
        'start_time' => '09:00:00',
        'end_time' => '10:30:00',
        'period' => 'Semester Ganjil 2026/2027',
        'room' => 'Studio A',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.schedules.store'), [
            'dance_class_id' => $classB->id,
            'day_of_week' => DayOfWeek::Wednesday->value,
            'start_time' => '10:30',
            'end_time' => '12:00',
            'period' => 'Semester Ganjil 2026/2027',
            'room' => 'Studio A',
        ])
        ->assertRedirect(route('admin.schedules.index'))
        ->assertSessionHas('success');

    expect(Schedule::query()->count())->toBe(2);
});

it('does not flag self-conflict when editing an existing schedule', function () {
    $admin = User::factory()->superadmin()->create();
    $class = DanceClass::factory()->create();

    $schedule = Schedule::factory()->for($class)->create([
        'day_of_week' => DayOfWeek::Thursday,
        'start_time' => '09:00:00',
        'end_time' => '10:30:00',
        'period' => 'Semester Ganjil 2026/2027',
        'room' => 'Studio A',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.schedules.update', $schedule), [
            'dance_class_id' => $class->id,
            'day_of_week' => DayOfWeek::Thursday->value,
            'start_time' => '09:30',
            'end_time' => '11:00',
            'period' => 'Semester Ganjil 2026/2027',
            'room' => 'Studio A',
        ])
        ->assertRedirect(route('admin.schedules.index'))
        ->assertSessionHas('success');

    expect($schedule->fresh()->time_range)->toBe('09:30 - 11:00');
});

it('allows the same room, day, time, and teacher in a different period', function () {
    $admin = User::factory()->superadmin()->create();
    $teacher = User::factory()->teacher()->create();
    $class = DanceClass::factory()->for($teacher, 'teacher')->create();

    Schedule::factory()->for($class)->create([
        'day_of_week' => DayOfWeek::Friday,
        'start_time' => '09:00:00',
        'end_time' => '10:30:00',
        'period' => 'Semester Ganjil 2026/2027',
        'room' => 'Studio A',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.schedules.store'), [
            'dance_class_id' => $class->id,
            'day_of_week' => DayOfWeek::Friday->value,
            'start_time' => '09:00',
            'end_time' => '10:30',
            'period' => 'Semester Genap 2026/2027',
            'room' => 'Studio A',
        ])
        ->assertRedirect(route('admin.schedules.index'))
        ->assertSessionHas('success');

    expect(Schedule::query()->count())->toBe(2);
});

it('rejects changing a class teacher if the new teacher has a conflicting schedule', function () {
    $admin = User::factory()->superadmin()->create();
    $teacherA = User::factory()->teacher()->create(['name' => 'Guru A']);
    $teacherB = User::factory()->teacher()->create(['name' => 'Guru B']);

    $classA = DanceClass::factory()->for($teacherA, 'teacher')->create(['name' => 'Kelas Pagi A']);
    $classB = DanceClass::factory()->for($teacherB, 'teacher')->create(['name' => 'Kelas Pagi B']);

    Schedule::factory()->for($classA)->create([
        'day_of_week' => DayOfWeek::Saturday,
        'start_time' => '09:00:00',
        'end_time' => '10:30:00',
        'period' => 'Semester Ganjil 2026/2027',
        'room' => 'Studio A',
    ]);

    Schedule::factory()->for($classB)->create([
        'day_of_week' => DayOfWeek::Saturday,
        'start_time' => '10:00:00',
        'end_time' => '11:30:00',
        'period' => 'Semester Ganjil 2026/2027',
        'room' => 'Studio B',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.classes.edit', $classA))
        ->put(route('admin.classes.update', $classA), [
            'name' => $classA->name,
            'category_id' => $classA->category_id,
            'teacher_id' => $teacherB->id,
            'description' => $classA->description,
            'capacity' => $classA->capacity,
            'status' => $classA->status->value,
        ])
        ->assertRedirect(route('admin.classes.edit', $classA))
        ->assertSessionHasErrors('teacher_id');

    expect(session('errors')->first('teacher_id'))->toContain('Bentrok guru');
});
