<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Ensure the authenticated user has the given permission.
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = Auth::user();

        if (! $user) {
            return response()->json([
                'message' => 'Forbidden.',
            ], Response::HTTP_FORBIDDEN);
        }

        // With the account-aware registrar, $user->can() is authoritative in current scope
        try {
            if ($user->can($permission) || $user->checkPermissionTo($permission)) {
                return $next($request);
            }
        } catch (PermissionDoesNotExist $exception) {
            report($exception);
        }

        return response()->json(['message' => 'Forbidden.'], Response::HTTP_FORBIDDEN);
    }
}
