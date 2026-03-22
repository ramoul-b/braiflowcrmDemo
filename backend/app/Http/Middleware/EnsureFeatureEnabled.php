<?php

namespace App\Http\Middleware;

use App\Exceptions\FeatureDisabledException;
use App\Services\Features\FeatureService;
use Closure;
use Illuminate\Http\Request;

class EnsureFeatureEnabled
{
    public function __construct(private readonly FeatureService $features)
    {
    }

    public function handle(Request $request, Closure $next, string $featureKey)
    {
        $account = $request->user()?->account;

        try {
            $this->features->ensure($featureKey, $account);
        } catch (FeatureDisabledException $e) {
            return response()->json([
                'message' => 'Feature not available for this account.',
                'feature' => $e->featureKey,
            ], 403);
        }

        return $next($request);
    }
}
