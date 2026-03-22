<?php

namespace App\Http\Middleware;

use App\Services\Api\ApiService;
use App\Services\Features\FeatureService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class EnsureFeatureQuota
{
    public function __construct(private readonly FeatureService $features)
    {
    }

    public function handle(Request $request, Closure $next, string $featureKey, string $quotaKey)
    {
        $account = $request->user()?->account;
        if (! $account) {
            return $next($request);
        }

        if (! $this->features->enabled($featureKey, $account)) {
            return $next($request);
        }

        $quota = $this->resolveQuota($this->features->limits($featureKey, $account), $quotaKey);
        if ($quota === null) {
            return $next($request);
        }

        $max = (int) ($quota['max'] ?? 0);
        if ($max < 1) {
            return $next($request);
        }

        $decaySeconds = max(1, (int) ($quota['decay_seconds'] ?? $quota['period_seconds'] ?? 3600));
        $rateKey = sprintf('feature_quota:%s:%s:%s', $account->id, $featureKey, $quotaKey);

        if (RateLimiter::tooManyAttempts($rateKey, $max)) {
            $retryAfter = RateLimiter::availableIn($rateKey);

            return ApiService::response([
                'message' => 'Feature quota exceeded.',
                'errors' => [
                    [
                        'path' => $quotaKey,
                        'code' => 'QUOTA_EXCEEDED',
                        'message' => 'Quota exceeded for this feature. Try again later.',
                    ],
                ],
                'feature' => $featureKey,
                'quota' => [
                    'key' => $quotaKey,
                    'max' => $max,
                    'decay_seconds' => $decaySeconds,
                    'retry_after' => $retryAfter,
                ],
                'retry_after' => $retryAfter,
            ], 429);
        }

        RateLimiter::hit($rateKey, $decaySeconds);

        return $next($request);
    }

    /**
     * @param array<string, mixed> $limits
     * @return array<string, mixed>|null
     */
    private function resolveQuota(array $limits, string $quotaKey): ?array
    {
        $quotas = (array) ($limits['quotas'] ?? []);
        $rawQuota = $quotas[$quotaKey] ?? ($limits[$quotaKey] ?? null);

        if (is_int($rawQuota)) {
            return ['max' => $rawQuota];
        }
        if (is_array($rawQuota)) {
            return $rawQuota;
        }

        return null;
    }
}
