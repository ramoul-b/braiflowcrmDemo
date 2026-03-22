<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePack
{
    /**
     * Ensure the authenticated account uses the required tax pack.
     * Usage: ->middleware('pack:france') or ->middleware('pack:italy')
     */
    public function handle(Request $request, Closure $next, string $required): Response
    {
        $user = $request->user();
        if (! $user || ! $user->account) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $pack = (string) ($user->account->tax_pack ?? '');
        if (strcasecmp($pack, $required) !== 0) {
            return response()->json(['message' => 'Not available for this account.'], 404);
        }

        return $next($request);
    }
}

