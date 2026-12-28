<?php

namespace App\Providers;

use App\Models\Material;
use App\Models\MaterialRevision;
use App\Models\MaterialVariant;
use App\Policies\MaterialPolicy;
use App\Policies\MaterialRevisionPolicy;
use App\Policies\MaterialVariantPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
        Gate::policy(Material::class, MaterialPolicy::class);
        Gate::policy(MaterialRevision::class, MaterialRevisionPolicy::class);
        Gate::policy(MaterialVariant::class, MaterialVariantPolicy::class);
    }
}
