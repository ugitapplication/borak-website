<?php

namespace App\Providers;

use App\Models\Amenity;
use App\Models\NavigationItem;
use App\Models\Office;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\SiteSetting;
use App\Policies\AmenityPolicy;
use App\Policies\NavigationItemPolicy;
use App\Policies\OfficePolicy;
use App\Policies\PagePolicy;
use App\Policies\ProjectCategoryPolicy;
use App\Policies\ProjectPolicy;
use App\Policies\RolePolicy;
use App\Policies\SettingsPolicy;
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
        Gate::policy(NavigationItem::class, NavigationItemPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(ProjectCategory::class, ProjectCategoryPolicy::class);
        Gate::policy(Amenity::class, AmenityPolicy::class);
        Gate::policy(SiteSetting::class, SettingsPolicy::class);
        Gate::policy(Office::class, OfficePolicy::class);

        FilamentAsset::register([
            Js::make('borak-media-image', resource_path('js/filament/borak-media-image.js'))->module(),
        ], 'borak/cms');
    }
}
