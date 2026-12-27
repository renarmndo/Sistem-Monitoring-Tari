<?php

use App\Models\Category;
use App\Models\DanceClass;
use App\Models\User;
use App\Services\SettingService;

it('renders landing page with active categories, open classes, and category filter', function () {
    $kids = Category::factory()->create(['name' => 'Kids', 'slug' => 'kids']);
    $teen = Category::factory()->create(['name' => 'Teen', 'slug' => 'teen']);

    DanceClass::factory()->for($kids)->open()->create(['name' => 'Ballet Kids Pemula']);
    DanceClass::factory()->for($teen)->open()->create(['name' => 'Hip-Hop Teen']);
    DanceClass::factory()->for($kids)->closed()->create(['name' => 'Kelas Tertutup']);
    DanceClass::factory()->for($kids)->archived()->create(['name' => 'Kelas Arsip']);

    $this->get(route('public.landing'))
        ->assertOk()
        ->assertSee('Ballet Kids Pemula')
        ->assertSee('Hip-Hop Teen')
        ->assertDontSee('Kelas Tertutup')
        ->assertDontSee('Kelas Arsip')
        ->assertSee('Daftar Sekarang');

    $this->get(route('public.landing', ['category' => 'kids']))
        ->assertOk()
        ->assertSee('Ballet Kids Pemula')
        ->assertDontSee('Hip-Hop Teen');
});

it('shows Dashboard button on landing page when user is authenticated', function () {
    $student = User::factory()->student()->create();

    $this->actingAs($student)
        ->get(route('public.landing'))
        ->assertOk()
        ->assertSee('Dashboard')
        ->assertDontSee('Daftar Siswa');
});

it('caches and invalidates system settings via SettingService', function () {
    $admin = User::factory()->superadmin()->create();
    $service = app(SettingService::class);

    $service->update(['academy_name' => 'Studio Tari Melati'], $admin);
    expect($service->get('academy_name'))->toBe('Studio Tari Melati');

    $service->update(['academy_name' => 'Studio Tari Cempaka', 'allow_teacher_grading' => false], $admin);
    expect($service->get('academy_name'))->toBe('Studio Tari Cempaka')
        ->and($service->bool('allow_teacher_grading'))->toBeFalse();
});
