<?php

namespace App\Http\Middleware;

use App\Services\License\LicenseService;
use Closure;
use Illuminate\Http\Request;

class EnsureLicenseIsActive
{
    public function __construct(private readonly LicenseService $service)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        // Whitelist auth endpoints and license endpoints to allow sign-in and activation flows
        $path = ltrim($request->path(), '/');
        $isApi = str_starts_with($path, 'api/');
        $isAuth = $request->is('api/v1/auth/*');
        $isLicense = $request->is('api/v1/license') || $request->is('api/v1/license/*');

        if ($isApi && $this->service->isRequired() && ! $this->service->isActive() && !($isAuth || $isLicense)) {
            return response()->json([
                'message' => 'License required',
                'license' => $this->service->status(),
            ], 402); // Payment Required
        }
        return $next($request);
    }
}
