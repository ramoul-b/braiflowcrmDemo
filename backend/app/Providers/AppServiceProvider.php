<?php

namespace App\Providers;

use App\Support\Permissions\CurrentTeamResolver;
use App\Observers\SearchIndexObserver;
use App\Models\Contact;
use App\Models\Lead;
use App\Models\Company;
use App\Models\Deal;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Contracts\PermissionsTeamResolver;
use Spatie\Permission\PermissionRegistrar;
use App\Support\Permissions\AccountAwarePermissionRegistrar;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PermissionsTeamResolver::class, CurrentTeamResolver::class);
        // Override Spatie registrar to be account-aware in addition to team scoping
        $this->app->singleton(PermissionRegistrar::class, AccountAwarePermissionRegistrar::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Ensure our registrar override wins over Spatie's provider (which binds in its boot)
        $this->app->singleton(PermissionRegistrar::class, AccountAwarePermissionRegistrar::class);

        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            return config('app.frontend_url')."/password-reset/$token?email={$notifiable->getEmailForPasswordReset()}";
        });

        if (config('meilisearch.enabled')) {
            Contact::observe(SearchIndexObserver::class);
            Lead::observe(SearchIndexObserver::class);
            Company::observe(SearchIndexObserver::class);
            Deal::observe(SearchIndexObserver::class);
        }
    }
}
