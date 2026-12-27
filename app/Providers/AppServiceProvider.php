<?php

namespace App\Providers;

use App\Models\SystemSetting;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.tailwind');
        Blade::component('layouts.app', 'layouts.app');
        Blade::component('layouts.guest', 'layouts.guest');
        Blade::component('layouts.public', 'layouts.public');

        View::composer(['layouts.*', 'public.*', 'auth.*'], function ($view): void {
            $defaults = [
                'academy_name' => config('app.name', 'Akademi Tari'),
                'academy_tagline' => 'Pembelajaran & Monitoring Kemampuan Tari Terstruktur',
                'academy_description' => 'Akademi tari terpadu untuk anak, remaja, dan dewasa.',
                'academy_address' => 'Jl. Seni Budaya No. 18, Jakarta Selatan',
                'academy_email' => 'info@akademitari.test',
                'academy_phone' => '0812-0000-0000',
                'academy_hours' => 'Senin – Sabtu, 08:00 – 20:00',
                'academy_logo' => null,
            ];

            $stored = [];
            if (Schema::hasTable('system_settings')) {
                $stored = SystemSetting::query()
                    ->whereIn('key', array_keys($defaults))
                    ->pluck('value', 'key')
                    ->toArray();
            }

            $settings = array_merge($defaults, array_filter($stored, fn ($v) => $v !== null && $v !== ''));

            $view->with('academySettings', $settings);
        });
    }
}
