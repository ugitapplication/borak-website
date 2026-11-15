<?php

namespace App\Providers;

use App\Models\Page;
use App\Policies\PagePolicy;
use App\Policies\RolePolicy;
use Filament\Support\Assets\Js;
use Filament\Support\Facades\FilamentAsset;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Role;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Page::class, PagePolicy::class);

        FilamentAsset::register([
            Js::make('borak-media-image', resource_path('js/filament/borak-media-image.js'))->module(),
        ], 'borak/cms');
    }
}
