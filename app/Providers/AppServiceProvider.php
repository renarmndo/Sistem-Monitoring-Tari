<?php

namespace App\Providers;

use App\Services\SettingService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingService::class);
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());
        Paginator::defaultView('vendor.pagination.tailwind');
        Blade::component('layouts.app', 'layouts.app');
        Blade::component('layouts.guest', 'layouts.guest');
        Blade::component('layouts.public', 'layouts.public');

        View::composer('*', function ($view): void {
            $view->with('academySettings', app(SettingService::class)->all());
        });
    }
}
