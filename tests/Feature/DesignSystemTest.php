<?php

use App\Models\User;

it('renders app shell with fixed sidebar, topbar hamburger, and breadcrumbs across all roles', function (string $factoryMethod, string $routeName, string $expectedMenu) {
    $user = User::factory()->{$factoryMethod}()->create();

    $this->actingAs($user)
        ->get(route($routeName))
        ->assertOk()
        ->assertSee($expectedMenu)
        ->assertSee('aria-label="Toggle navigasi"', false)
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertDontSee('Kembali');
})->with([
    'superadmin' => ['superadmin', 'admin.dashboard', 'Manajemen Pendaftaran'],
    'teacher' => ['teacher', 'teacher.dashboard', 'Jadwal Mengajar'],
    'student' => ['student', 'student.dashboard', 'Nilai dan Evaluasi'],
]);

it('renders guest auth screens using breadcrumb navigation without back button', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee('Masuk ke akun Anda')
        ->assertDontSee('Kembali');

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('aria-label="Breadcrumb"', false)
        ->assertSee('Registrasi akun siswa')
        ->assertDontSee('Kembali');
});

it('renders landing page without back buttons and with responsive navigation', function () {
    $this->get(route('public.landing'))
        ->assertOk()
        ->assertSee('aria-label="Toggle menu navigasi"', false)
        ->assertDontSee('Kembali');
});
