<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;
use App\Exceptions\FeatureDisabledException;

return Application::configure(basePath: dirname(__DIR__))
    ->withProviders([
        App\Providers\AppServiceProvider::class,
        App\Providers\AuthServiceProvider::class,
        App\Providers\BroadcastServiceProvider::class,
    ])
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(HandleCors::class);

        // For a token-based API, avoid stateful cookie sessions on the API group.
        // If you need cookie-based SPA auth, re-enable EnsureFrontendRequestsAreStateful.
        // $middleware->api(prepend: [
        //     \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        // ]);

        $middleware->appendToGroup('api', \App\Http\Middleware\AssignRequestId::class);
        $middleware->appendToGroup('api', \App\Http\Middleware\ForceJsonResponse::class);

        $middleware->alias([
            'auth' => \App\Http\Middleware\Authenticate::class,
            'locale' => \App\Http\Middleware\SetLocale::class,
            'permission' => \App\Http\Middleware\CheckPermission::class,
            'verified' => \App\Http\Middleware\EnsureEmailIsVerified::class,
            'permissions.team' => \App\Http\Middleware\SetPermissionsTeamFromUser::class,
            'license' => \App\Http\Middleware\EnsureLicenseIsActive::class,
            'feature' => \App\Http\Middleware\EnsureFeatureEnabled::class,
            'feature.quota' => \App\Http\Middleware\EnsureFeatureQuota::class,
            'pack' => \App\Http\Middleware\EnsurePack::class,
            'portal' => \App\Http\Middleware\PortalAuthenticate::class,
        ]);

        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (FeatureDisabledException $e) {
            return response()->json([
                'message' => 'Feature not available for this account.',
                'feature' => $e->featureKey,
            ], 403);
        });
    })->create();
