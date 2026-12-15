<?php

namespace App\Providers;

use App\Models\CorrectionRequest;
use App\Models\SchoolClass;
use App\Models\User;
use App\Policies\CorrectionRequestPolicy;
use App\Policies\SchoolClassPolicy;
use Illuminate\Database\Eloquent\Model;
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
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        Gate::policy(SchoolClass::class, SchoolClassPolicy::class);
        Gate::policy(CorrectionRequest::class, CorrectionRequestPolicy::class);

        Gate::define('access-teacher-portal', fn (User $user): bool => $user->isTeacher());
        Gate::define('access-principal-portal', fn (User $user): bool => $user->isPrincipal());
    }
}
