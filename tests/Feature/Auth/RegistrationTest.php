<?php

use App\Enums\UserRole;
use App\Models\SystemSetting;
use App\Models\User;

it('registers a student account with profile and redirects to login without auto-login', function () {
    $response = $this->post(route('register'), [
        'name' => 'Alya Kusuma',
        'email' => 'alya@example.test',
        'phone' => '081234567890',
        'date_of_birth' => '2012-05-14',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHas('success', 'Registrasi berhasil, silakan login menggunakan akun Anda.');

    $this->assertGuest();

    $user = User::query()->where('email', 'alya@example.test')->first();

    expect($user)->not->toBeNull()
        ->and($user->role)->toBe(UserRole::Student)
        ->and($user->is_active)->toBeTrue()
        ->and($user->phone)->toBe('081234567890')
        ->and($user->studentProfile)->not->toBeNull()
        ->and($user->studentProfile->date_of_birth->toDateString())->toBe('2012-05-14');
});

it('rejects duplicate email and invalid fields during student registration', function () {
    User::factory()->student()->create(['email' => 'dup@example.test']);

    $this->from(route('register'))
        ->post(route('register'), [
            'name' => 'Tester',
            'email' => 'dup@example.test',
            'phone' => '123',
            'date_of_birth' => now()->addDay()->toDateString(),
            'password' => 'short',
            'password_confirmation' => 'mismatch',
        ])
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors(['email', 'phone', 'date_of_birth', 'password']);
});

it('hides registration form and returns 403 on POST when student registration is closed', function () {
    SystemSetting::query()->create([
        'key' => 'allow_student_registration',
        'value' => '0',
        'group' => 'policy',
        'type' => 'boolean',
    ]);

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Registrasi siswa sedang ditutup')
        ->assertDontSee('<form', false);

    $this->post(route('register'), [
        'name' => 'Calon Siswa',
        'email' => 'calon@example.test',
        'phone' => '081234567890',
        'date_of_birth' => '2012-05-14',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertForbidden();
});
