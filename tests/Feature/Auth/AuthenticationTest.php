<?php

use App\Models\User;

it('renders the login screen for guests', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Masuk ke akun Anda');
});

it('redirects each role to its respective dashboard after login', function (string $factoryMethod, string $expectedRoute) {
    $user = User::factory()->{$factoryMethod}()->create([
        'password' => 'secret123',
    ]);

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'secret123',
    ])->assertRedirect(route($expectedRoute));

    $this->assertAuthenticatedAs($user);
})->with([
    'superadmin' => ['superadmin', 'admin.dashboard'],
    'teacher' => ['teacher', 'teacher.dashboard'],
    'student' => ['student', 'student.dashboard'],
]);

it('rejects login with invalid credentials using Indonesian message', function () {
    $user = User::factory()->student()->create([
        'password' => 'secret123',
    ]);

    $this->from(route('login'))
        ->post(route('login'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'email' => 'Email atau password tidak sesuai.',
        ]);

    $this->assertGuest();
});

it('rejects login for inactive accounts', function () {
    $user = User::factory()->student()->inactive()->create([
        'password' => 'secret123',
    ]);

    $this->from(route('login'))
        ->post(route('login'), [
            'email' => $user->email,
            'password' => 'secret123',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors([
            'email' => 'Akun Anda sedang dinonaktifkan. Hubungi administrator.',
        ]);

    $this->assertGuest();
});

it('rate limits login after 5 failed attempts', function () {
    $user = User::factory()->student()->create([
        'password' => 'secret123',
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    $response = $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'secret123',
    ]);

    $response->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toContain('Terlalu banyak percobaan login');
    $this->assertGuest();
});

it('logs out a user deactivated mid-session via active middleware', function () {
    $student = User::factory()->student()->inactive()->create();

    $this->actingAs($student)
        ->get(route('student.dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', 'Akun Anda sedang dinonaktifkan. Hubungi administrator.');

    $this->assertGuest();
});

it('logs out authenticated users and redirects to landing page', function () {
    $student = User::factory()->student()->create();

    $this->actingAs($student)
        ->post(route('logout'))
        ->assertRedirect('/');

    $this->assertGuest();
});

it('enforces role-based access control across dashboards', function () {
    $admin = User::factory()->superadmin()->create();
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->student()->create();

    // Guest redirected to login
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    $this->get(route('teacher.dashboard'))->assertRedirect(route('login'));
    $this->get(route('student.dashboard'))->assertRedirect(route('login'));

    // Student cannot access admin or teacher
    $this->actingAs($student)->get(route('student.dashboard'))->assertOk();
    $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($student)->get(route('teacher.dashboard'))->assertForbidden();

    // Teacher cannot access admin or student
    $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk();
    $this->actingAs($teacher)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($teacher)->get(route('student.dashboard'))->assertForbidden();

    // Superadmin cannot access teacher or student panels
    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    $this->actingAs($admin)->get(route('teacher.dashboard'))->assertForbidden();
    $this->actingAs($admin)->get(route('student.dashboard'))->assertForbidden();
});

it('redirects already authenticated users away from login and register pages to their dashboard', function () {
    $teacher = User::factory()->teacher()->create();

    $this->actingAs($teacher)->get(route('login'))->assertRedirect(route('teacher.dashboard'));
    $this->actingAs($teacher)->get(route('register'))->assertRedirect(route('teacher.dashboard'));
});
