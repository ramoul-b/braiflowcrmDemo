<?php

namespace App\Services\Api\V1\Auth;

use App\Exceptions\ApiException;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class AuthService
{
    /**
     * @return array<string, mixed>
     */
    public function login(LoginRequest $request): array
    {
        $request->authenticate();
        if (method_exists($request, 'hasSession') && $request->hasSession()) {
            $request->session()->regenerate();
        }

        $user = Auth::user() ?: $request->user();
        if (! $user) {
            throw new ApiException(
                message: __('messages.auth.unable_to_authenticate'),
                status: ResponseAlias::HTTP_UNAUTHORIZED
            );
        }

        $user->load(['account', 'team:id,name', 'roles:id,name']);
        $token = $user->createToken('api');

        return [
            'token' => $token,
            'user' => $user,
        ];
    }

    public function logout(Request $request): void
    {
        $user = $request->user();

        // Logout session-based guard
        Auth::guard('web')->logout();

        // If authenticated via API token, revoke current token when possible
        if ($user && method_exists($user, 'currentAccessToken')) {
            $token = $user->currentAccessToken();
            if ($token && method_exists($token, 'delete')) {
                $token->delete();
            }
        }

        // Invalidate session if present
        if (method_exists($request, 'hasSession') && $request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        // Ensure the current request cycle no longer sees an authenticated user (for tests)
        if (method_exists($request, 'setUserResolver')) {
            $request->setUserResolver(fn () => null);
        }

        // Restore default guard to configured one (avoid lingering request guard like sanctum)
        \Illuminate\Support\Facades\Auth::shouldUse((string) config('auth.defaults.guard', 'web'));
    }
}
